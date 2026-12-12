<?php
require "config.php";
require "mots_de_passe.php";

ecrire_entete("Inscription");

$mot_de_passe = lire_mot_de_passe($_POST["mot_de_passe"] ?? null);
if (isset($_POST["nom"]) && $_POST["nom"] != ""
	&& isset($_POST["email"]) && $_POST["email"] != ""
	&& $mot_de_passe !== ""
	&& isset($_POST["type_profil"]) && $_POST["type_profil"] != ""
	&& isset($_POST["role"]) && $_POST["role"] != "") {

	$nom = trim($_POST["nom"]);
	$email = trim($_POST["email"]);
	$type_profil = trim($_POST["type_profil"]);
	$role = trim($_POST["role"]);

	if (($type_profil != "particulier" && $type_profil != "association" && $type_profil != "entreprise")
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
			$mot_de_passe_hash = hacher_mot_de_passe($mot_de_passe);

			$sql = "INSERT INTO utilisateur (nom, email, mot_de_passe, role, type_profil, statut, date_inscription)
				VALUES (?, ?, ?, ?, ?, 'actif', NOW())";
			$stmt = $conn->prepare($sql);
			if ($stmt) {
				$stmt->bind_param("sssss", $nom, $email, $mot_de_passe_hash, $role, $type_profil);
				if ($stmt->execute()) {
					ecrire_message("ok", "Votre compte a bien été créé. Vous pouvez maintenant vous connecter.", "connexion.php", "Se connecter");
				} else {
					ecrire_message("erreur", "Erreur lors de l'enregistrement.", "inscription.php", "Retour au formulaire");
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
