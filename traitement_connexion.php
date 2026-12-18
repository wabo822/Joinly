<?php
require "config.php";
require "verification_email.php";
require "mots_de_passe.php";

$mot_de_passe = lire_mot_de_passe($_POST["mot_de_passe"] ?? null);
$message_type = "";
$message_texte = "";
$message_url = "";
$message_libelle = "";
$rediriger_interets = false;

if (isset($_POST["email"]) && $_POST["email"] != "" && $mot_de_passe !== "") {

	$email = trim($_POST["email"]);

	$sql = "SELECT id, nom, mot_de_passe, role, statut, email, email_verifie_le, interets_choisis_le FROM utilisateur WHERE email = ?";
	$stmt = $conn->prepare($sql);
	$ligne = null;
	if ($stmt) {
		$stmt->bind_param("s", $email);
		$stmt->execute();
		$ligne = $stmt->get_result()->fetch_assoc();
		$stmt->close();
	}

	$compatible_bcrypt = mot_de_passe_compatible_bcrypt($mot_de_passe);
	$est_hache = $ligne && password_get_info($ligne["mot_de_passe"])["algoName"] !== "unknown";
	$mot_de_passe_valide = false;
	if ($est_hache) {
		$mot_de_passe_valide = $compatible_bcrypt && password_verify($mot_de_passe, $ligne["mot_de_passe"]);
	} else if ($ligne) {
		// Les anciens comptes ont encore le mot de passe en clair.
		$mot_de_passe_valide = hash_equals($ligne["mot_de_passe"], $mot_de_passe);
	}

	if ($mot_de_passe_valide && $ligne["statut"] == "actif" && $ligne["email_verifie_le"] === null) {
		session_regenerate_id(true);
		unset($_SESSION["utilisateur_id"], $_SESSION["nom"], $_SESSION["role"]);
		retenir_verification($ligne["id"], $ligne["email"]);
		$message_type = "erreur";
		$message_texte = "Confirmez votre adresse avant de vous connecter.";
		$message_url = "verifier_email.php";
		$message_libelle = "Vérifier mon adresse";
	} else if ($mot_de_passe_valide && $ligne["statut"] == "actif") {
		if (!$est_hache && $compatible_bcrypt) {
			$hachage = password_hash($mot_de_passe, PASSWORD_BCRYPT);
			// Ne pas écraser un changement de mot de passe concurrent.
			$migration = $conn->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id = ? AND BINARY mot_de_passe = ? AND statut = 'actif'");
			$migration->bind_param("sis", $hachage, $ligne["id"], $ligne["mot_de_passe"]);
			$migration->execute();
			$migration->close();
		}
		session_regenerate_id(true);
		unset($_SESSION["verification_email"]);
		$_SESSION["utilisateur_id"] = $ligne["id"];
		$_SESSION["nom"] = $ligne["nom"];
		$_SESSION["role"] = $ligne["role"];
		if ($ligne["interets_choisis_le"] === null) {
			$rediriger_interets = true;
		} else {
			$message_type = "ok";
			$message_texte = "Connexion réussie. Bienvenue, " . $ligne["nom"] . ".";
			$message_url = "activites.php";
			$message_libelle = "Voir les activités";
		}
	} else if ($mot_de_passe_valide) {
		$message_type = "erreur";
		$message_texte = "Ce compte est suspendu. Contactez l'administrateur.";
		$message_url = "connexion.php";
		$message_libelle = "Retour à la connexion";
	} else {
		$message_type = "erreur";
		$message_texte = "Adresse e-mail ou mot de passe incorrect.";
		$message_url = "connexion.php";
		$message_libelle = "Retour à la connexion";
	}
} else {
	$message_type = "erreur";
	$message_texte = "Merci de renseigner l'adresse e-mail et le mot de passe.";
	$message_url = "connexion.php";
	$message_libelle = "Retour à la connexion";
}

if ($rediriger_interets) {
	$conn->close();
	header("Location: interets.php");
	exit;
}

ecrire_entete("Connexion");
ecrire_message($message_type, $message_texte, $message_url, $message_libelle);

$conn->close();
ecrire_pied();
?>
