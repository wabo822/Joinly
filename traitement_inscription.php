<?php
require "config.php";
require "verification_email.php";
require "mots_de_passe.php";

ecrire_entete("Inscription");

$mot_de_passe = lire_mot_de_passe($_POST["mot_de_passe"] ?? null);
$mot_de_passe_confirmation = lire_mot_de_passe($_POST["mot_de_passe_confirmation"] ?? null);
if (est_connecte() || !csrf_valide()) {
	ecrire_message("erreur", "Reprenez l’inscription depuis le formulaire en étant déconnecté.", "inscription.php", "Retour au formulaire");
} else if (isset($_POST["nom"]) && $_POST["nom"] != ""
	&& isset($_POST["email"]) && $_POST["email"] != ""
	&& $mot_de_passe !== ""
	&& $mot_de_passe_confirmation !== ""
	&& isset($_POST["type_profil"]) && $_POST["type_profil"] != ""
	&& isset($_POST["role"]) && $_POST["role"] != "") {

	$nom = trim($_POST["nom"]);
	$email = trim($_POST["email"]);
	$type_profil = trim($_POST["type_profil"]);
	$role = trim($_POST["role"]);

	if (!adresse_verifiable($email)) {
		ecrire_message("erreur", "Adresse e-mail invalide.", "inscription.php", "Retour au formulaire");
	} else if ($mot_de_passe !== $mot_de_passe_confirmation) {
		ecrire_message("erreur", message_confirmation_mot_de_passe(), "inscription.php", "Retour au formulaire");
	} else if (!mot_de_passe_compatible_bcrypt($mot_de_passe)) {
		ecrire_message("erreur", "Utilisez un mot de passe de 72 octets maximum, sans caractère nul.", "inscription.php", "Retour au formulaire");
	} else if (!mot_de_passe_respecte_la_regle($mot_de_passe)) {
		ecrire_message("erreur", regle_mot_de_passe(), "inscription.php", "Retour au formulaire");
	} else if (($type_profil != "particulier" && $type_profil != "association" && $type_profil != "entreprise")
		|| ($role != "membre" && $role != "organisateur")) {
		ecrire_message("erreur", "Le type de profil ou le rôle n'est pas valide.", "inscription.php", "Retour au formulaire");
	} else {
		$sql_verif = "SELECT id FROM utilisateur WHERE email = ?";
		$stmt_verif = $conn->prepare($sql_verif);
		$existe = false;
		if ($stmt_verif) {
			$stmt_verif->bind_param("s", $email);
			$stmt_verif->execute();
			if ($stmt_verif->get_result()->fetch_assoc()) {
				$existe = true;
			}
			$stmt_verif->close();
		}

		if ($existe) {
			ecrire_message("erreur", "Un compte existe déjà avec cette adresse e-mail.", "inscription.php", "Retour au formulaire");
		} else {
			// Une association peut à la fois publier et participer.
			if ($type_profil === "association") {
				$role = "organisateur";
			}
			$mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_BCRYPT);

			$sql = "INSERT INTO utilisateur (nom, email, mot_de_passe, role, type_profil, statut, date_inscription, email_verifie_le, interets_choisis_le)
				VALUES (?, ?, ?, ?, ?, 'actif', NOW(), NULL, NULL)";
			$stmt = $conn->prepare($sql);
			if ($stmt) {
				$stmt->bind_param("sssss", $nom, $email, $mot_de_passe_hash, $role, $type_profil);
				try {
					$stmt->execute();
					retenir_verification($conn->insert_id, $email);
					proposer_envoi($conn);
				} catch (mysqli_sql_exception $e) {
					$message = $e->getCode() === 1062 ? "Cette adresse est déjà utilisée." : "Erreur lors de l’enregistrement.";
					ecrire_message("erreur", $message, "inscription.php", "Retour au formulaire");
				}
				$stmt->close();
			} else {
				ecrire_message("erreur", "Erreur lors de l'enregistrement.", "inscription.php", "Retour au formulaire");
			}
		}
	}
} else {
	ecrire_message("erreur", "Tous les champs sont obligatoires. Merci de remplir le formulaire.", "inscription.php", "Retour au formulaire");
}

$conn->close();
ecrire_pied();
?>
