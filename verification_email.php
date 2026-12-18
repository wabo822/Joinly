<?php
use PHPMailer\PHPMailer\PHPMailer;

function adresse_verifiable($email) {
    return is_string($email) && strlen($email) <= 150 && filter_var($email, FILTER_VALIDATE_EMAIL);
}

function parametres_email() {
    $fichier = getenv('JOINLY_MAIL_CONFIG') ?: '/etc/joinly-simple/mail.json';
    $config = json_decode(file_get_contents($fichier), true, 512, JSON_THROW_ON_ERROR);
    if (strlen($config['CODE_KEY'] ?? '') < 32) {
        throw new RuntimeException('Configuration de vérification incomplète.');
    }
    return $config;
}

function empreinte_code($cle, $id, $destination, $code) {
    return hash_hmac('sha256', $id . ':' . $destination . ':' . $code, $cle);
}

function envoyer_code_smtp($config, $destination, $code) {
    require_once '/opt/joinly-simple-mail/vendor/autoload.php';
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['SMTP_HOST'];
    $mail->Port = (int) $config['SMTP_PORT'];
    $mail->SMTPAuth = true;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Username = $config['SMTP_USER'];
    $mail->Password = $config['SMTP_PASSWORD'];
    $mail->Timeout = 8;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($config['MAIL_FROM'], 'Joinly');
    $mail->addAddress($destination);
    $mail->Subject = 'Confirmez votre adresse Joinly';
    $mail->Body = "Votre code Joinly est : $code\n\nSaisissez-le sur Joinly dans les 15 minutes. Si vous n’avez pas demandé ce code, ignorez ce message.";
    $mail->send();
}

function retenir_verification($id, $email) {
    $_SESSION['verification_email'] = ['id' => (int) $id, 'email' => $email];
}

function compte_a_verifier($conn, $contexte) {
    $user = $conn->execute_query('SELECT email, email_verifie_le, statut FROM utilisateur WHERE id = ? FOR UPDATE',
        [$contexte['id']])->fetch_assoc();
    // Seule l’adresse fournie à la création du compte peut être confirmée.
    if (!$user || $user['statut'] !== 'actif' || $user['email_verifie_le'] !== null
        || $user['email'] !== $contexte['email'] || est_connecte()) {
        throw new DomainException('Cette vérification ne correspond plus au compte.');
    }
}

// Le verrou sur le compte sérialise les renvois et la consommation du code.
function demander_code($conn, $contexte) {
    $config = parametres_email();
    $id = $contexte['id'];
    $email = $contexte['email'];
    if (!adresse_verifiable($email)) {
        throw new DomainException('Adresse e-mail invalide.');
    }
    $code = sprintf('%06d', random_int(0, 999999));
    $conn->begin_transaction();
    try {
        compte_a_verifier($conn, $contexte);
        $recent = $conn->execute_query('SELECT 1 FROM verification_email
            WHERE utilisateur_id = ? AND envoye_le > NOW() - INTERVAL 60 SECOND', [$id])->fetch_row();
        if ($recent) {
            throw new DomainException('Attendez 60 secondes entre deux envois.');
        }
        // Un même client ne peut pas multiplier les envois en créant des comptes.
        $source = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local', $config['CODE_KEY']);
        $conn->query('DELETE FROM quota_email WHERE debut < NOW() - INTERVAL 1 DAY LIMIT 50');
        $conn->execute_query('INSERT INTO quota_email (source, debut, nombre) VALUES (?, NOW(), 1)
            ON DUPLICATE KEY UPDATE nombre = IF(debut <= NOW() - INTERVAL 1 HOUR, 1, nombre + 1),
            debut = IF(debut <= NOW() - INTERVAL 1 HOUR, NOW(), debut)', [$source]);
        $quota = $conn->execute_query('SELECT nombre FROM quota_email WHERE source = ?', [$source])->fetch_row();
        if ($quota[0] > 20) {
            throw new DomainException('Limite d’envoi atteinte. Réessayez dans une heure.');
        }
        $conn->execute_query('INSERT INTO verification_email
            (utilisateur_id, destination, empreinte, envoye_le, expire_le, essais)
            VALUES (?, ?, ?, NOW(), NOW() + INTERVAL 15 MINUTE, 0)
            ON DUPLICATE KEY UPDATE destination = VALUES(destination), empreinte = VALUES(empreinte),
            envoye_le = VALUES(envoye_le), expire_le = VALUES(expire_le), essais = 0',
            [$id, $email, empreinte_code($config['CODE_KEY'], $id, $email, $code)]);
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
    envoyer_code_smtp($config, $email, $code);
}

function proposer_envoi($conn) {
    try {
        demander_code($conn, $_SESSION['verification_email']);
        ecrire_message('ok', 'Code envoyé. Vérifiez aussi vos courriers indésirables.', 'verifier_email.php', 'Saisir le code');
    } catch (DomainException $e) {
        ecrire_message('erreur', $e->getMessage(), 'verifier_email.php', 'Vérifier mon adresse');
    } catch (Throwable $e) {
        error_log('Joinly : échec de la demande de code (' . get_class($e) . ').');
        ecrire_message('erreur', 'Envoi indisponible. Vous pourrez redemander un code depuis la page de vérification.',
            'verifier_email.php', 'Vérifier mon adresse');
    }
}

function confirmer_code($conn, $contexte, $code) {
    $id = $contexte['id'];
    $email = $contexte['email'];
    $cle = parametres_email()['CODE_KEY'];
    $conn->begin_transaction();
    try {
        compte_a_verifier($conn, $contexte);
        $row = $conn->execute_query('SELECT empreinte, essais FROM verification_email
            WHERE utilisateur_id = ? AND BINARY destination = ? AND expire_le > NOW() FOR UPDATE', [$id, $email])->fetch_assoc();
        if (!$row || $row['essais'] >= 5) {
            throw new DomainException('Code expiré ou indisponible. Demandez un nouveau code.');
        }
        if (!hash_equals($row['empreinte'], empreinte_code($cle, $id, $email, $code))) {
            $conn->execute_query('UPDATE verification_email SET essais = essais + 1 WHERE utilisateur_id = ?', [$id]);
            $conn->commit();
            return false;
        }
        $conn->execute_query('UPDATE utilisateur SET email_verifie_le = NOW() WHERE id = ?', [$id]);
        $conn->execute_query('DELETE FROM verification_email WHERE utilisateur_id = ?', [$id]);
        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
