<?php
require 'config.php';
require 'verification_email.php';

$contexte = $_SESSION['verification_email'] ?? null;
$messages = [];
$renvoyer = false;

if (!$contexte) {
    $messages[] = ['erreur', 'Connectez-vous pour reprendre la vérification de votre adresse.', 'connexion.php', 'Se connecter'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_email_valide()) {
        $messages[] = ['erreur', 'Formulaire expiré. Réessayez depuis cette page.', '', ''];
    } elseif (($_POST['action'] ?? '') === 'renvoyer') {
        $renvoyer = true;
    } else {
        $code = $_POST['code'] ?? '';
        try {
            if (!is_string($code) || !preg_match('/^[0-9]{6}$/D', $code)) {
                throw new DomainException('Saisissez les six chiffres du code.');
            }
            if (!confirmer_code($conn, $contexte, $code)) {
                throw new DomainException('Code incorrect.');
            }
            $deja_connecte = est_connecte();
            unset($_SESSION['verification_email']);
            if (!$deja_connecte) {
                $compte = $conn->execute_query(
                    'SELECT id, nom, role, statut, interets_choisis_le FROM utilisateur WHERE id = ?',
                    [(int) $contexte['id']]
                )->fetch_assoc();
                if ($compte && $compte['statut'] === 'actif') {
                    session_regenerate_id(true);
                    unset($_SESSION['verification_email']);
                    $_SESSION['utilisateur_id'] = $compte['id'];
                    $_SESSION['nom'] = $compte['nom'];
                    $_SESSION['role'] = $compte['role'];
                    if ($compte['interets_choisis_le'] === null) {
                        $conn->close();
                        header("Location: interets.php");
                        exit;
                    }
                }
            }
            $connecte = est_connecte();
            $messages[] = ['ok', 'Votre adresse e-mail est confirmée.', $connecte ? 'compte.php' : 'connexion.php',
                $connecte ? 'Mon compte' : 'Se connecter'];
        } catch (DomainException $e) {
            $messages[] = ['erreur', $e->getMessage(), '', ''];
        } catch (Throwable $e) {
            error_log('Joinly : vérification indisponible (' . get_class($e) . ').');
            $messages[] = ['erreur', 'Vérification indisponible. Réessayez plus tard.', '', ''];
        }
    }
}

ecrire_entete('Vérifier mon adresse e-mail');
echo '<h1>Vérifier mon adresse e-mail</h1>';
if ($renvoyer) {
    proposer_envoi($conn);
}
foreach ($messages as $message) {
    ecrire_message($message[0], $message[1], $message[2], $message[3]);
}
if (isset($_SESSION['verification_email'])) {
?>
<p>Saisissez le code à six chiffres envoyé à <strong><?= echapper($contexte['email']) ?></strong>. Il est valable 15 minutes.</p>
<form class="formulaire" method="post">
    <?php champ_csrf_email(); ?>
    <label for="code">Code de vérification</label>
    <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" required>
    <button class="bouton" type="submit">Confirmer mon adresse</button>
</form>
<form method="post">
    <?php champ_csrf_email(); ?>
    <button class="bouton bouton-secondaire" type="submit" name="action" value="renvoyer">Renvoyer le code</button>
</form>
<?php
}
$conn->close();
ecrire_pied();
