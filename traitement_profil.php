<?php
require "config.php";
require "mots_de_passe.php";

ecrire_entete("Modifier mon profil");

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!csrf_valide()) {
	ecrire_message("erreur", "Formulaire expiré.", "compte.php", "Retour à mon compte");
} else if (isset($_POST["email"]) || isset($_POST["id"]) || isset($_POST["utilisateur_id"])) {
	ecrire_message("erreur", "L’adresse e-mail et l’identifiant ne sont pas modifiables.", "compte.php", "Retour à mon compte");
} else {
	$utilisateur_id = (int) $_SESSION["utilisateur_id"];
	$nom = is_string($_POST["nom"] ?? null) ? trim($_POST["nom"]) : "";
	$type_profil = is_string($_POST["type_profil"] ?? null) ? trim($_POST["type_profil"]) : "";
	$mot_de_passe_actuel = lire_mot_de_passe($_POST["mot_de_passe_actuel"] ?? null);
	$mot_de_passe = lire_mot_de_passe($_POST["mot_de_passe"] ?? null);
	$mot_de_passe_confirmation = lire_mot_de_passe($_POST["mot_de_passe_confirmation"] ?? null);
	$changer_mot_de_passe = $mot_de_passe_actuel !== "" || $mot_de_passe !== "" || $mot_de_passe_confirmation !== "";

	if (!preg_match('/^.{1,100}$/uD', $nom)) {
		ecrire_message("erreur", "Le nom doit contenir entre 1 et 100 caractères.", "compte.php", "Retour à mon compte");
	} else if ($type_profil != "particulier" && $type_profil != "association" && $type_profil != "entreprise") {
		ecrire_message("erreur", "Le type de profil n'est pas valide.", "compte.php", "Retour à mon compte");
	} else if ($changer_mot_de_passe && ($mot_de_passe_actuel === "" || $mot_de_passe === "" || $mot_de_passe_confirmation === "")) {
		ecrire_message("erreur", "Pour changer le mot de passe, renseignez le mot de passe actuel, le nouveau mot de passe et sa confirmation.", "compte.php", "Retour à mon compte");
	} else if ($changer_mot_de_passe && $mot_de_passe !== $mot_de_passe_confirmation) {
		ecrire_message("erreur", message_confirmation_mot_de_passe(), "compte.php", "Retour à mon compte");
	} else if ($changer_mot_de_passe && !mot_de_passe_compatible_bcrypt($mot_de_passe)) {
		ecrire_message("erreur", "Utilisez un mot de passe de 72 octets maximum, sans caractère nul.", "compte.php", "Retour à mon compte");
	} else if ($changer_mot_de_passe && !mot_de_passe_respecte_la_regle($mot_de_passe)) {
		ecrire_message("erreur", regle_mot_de_passe(), "compte.php", "Retour à mon compte");
	} else if ($changer_mot_de_passe && !mot_de_passe_actuel_correct($conn, $utilisateur_id, $mot_de_passe_actuel)) {
		ecrire_message("erreur", "Le mot de passe actuel est incorrect.", "compte.php", "Retour à mon compte");
	} else {
		// Seul le compte de la session peut être modifié, jamais son identifiant ou son e-mail.
		if ($changer_mot_de_passe) {
			$ok = $conn->execute_query("UPDATE utilisateur SET nom = ?, type_profil = ?, mot_de_passe = ? WHERE id = ?",
				[$nom, $type_profil, password_hash($mot_de_passe, PASSWORD_BCRYPT), $utilisateur_id]);
		} else {
			$ok = $conn->execute_query("UPDATE utilisateur SET nom = ?, type_profil = ? WHERE id = ?",
				[$nom, $type_profil, $utilisateur_id]);
		}
		if ($ok) {
			$_SESSION["nom"] = $nom;
			$_SESSION["type_profil"] = $type_profil;
			ecrire_message("ok", "Votre profil a été mis à jour.", "compte.php", "Retour à mon compte");
		} else {
			ecrire_message("erreur", "La mise à jour a échoué.", "compte.php", "Retour à mon compte");
		}
	}
}

$conn->close();
ecrire_pied();
?>
