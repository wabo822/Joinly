<?php
require "config.php";
require "verification_email.php";
require "mots_de_passe.php";

ecrire_entete("Connexion");

$mot_de_passe = lire_mot_de_passe($_POST["mot_de_passe"] ?? null);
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
		ecrire_message("erreur", "Confirmez votre adresse avant de vous connecter.", "verifier_email.php", "Vérifier mon adresse");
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
		$suite = "activites.php";
		$libelle_suite = "Voir les activités";
		$message = "Connexion réussie. Bienvenue, " . $ligne["nom"] . ".";
		if ($ligne["interets_choisis_le"] === null) {
			$suite = "interets.php";
			$libelle_suite = "Choisir mes centres d'intérêt";
			$message = $message . " Indiquez vos centres d'intérêt pour des activités plus adaptées.";
		}
		ecrire_message("ok", $message, $suite, $libelle_suite);
	} else if ($mot_de_passe_valide) {
		ecrire_message("erreur", "Ce compte est suspendu. Contactez l'administrateur.", "connexion.php", "Retour à la connexion");
	} else {
		ecrire_message("erreur", "Adresse e-mail ou mot de passe incorrect.", "connexion.php", "Retour à la connexion");
	}
} else {
	ecrire_message("erreur", "Merci de renseigner l'adresse e-mail et le mot de passe.", "connexion.php", "Retour à la connexion");
}

$conn->close();
ecrire_pied();
?>
