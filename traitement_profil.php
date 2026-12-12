<?php
require "config.php";
require "mots_de_passe.php";

ecrire_entete("Modifier mon profil");

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!(isset($_POST["nom"]) && $_POST["nom"] != ""
	&& isset($_POST["email"]) && $_POST["email"] != ""
	&& isset($_POST["type_profil"]) && $_POST["type_profil"] != "")) {
	ecrire_message("erreur", "Le nom, l'adresse e-mail et le type de profil sont obligatoires.", "compte.php", "Retour à mon compte");
} else {
	$utilisateur_id = $_SESSION["utilisateur_id"] + 0;
	$nom = trim($_POST["nom"]);
	$email = trim($_POST["email"]);
	$type_profil = trim($_POST["type_profil"]);
	$mot_de_passe = lire_mot_de_passe($_POST["mot_de_passe"] ?? null);

	if ($type_profil != "particulier" && $type_profil != "association" && $type_profil != "entreprise") {
		ecrire_message("erreur", "Le type de profil n'est pas valide.", "compte.php", "Retour à mon compte");
	} else {
		$sql_verif = "SELECT id FROM utilisateur WHERE email = ? AND id <> ?";
		$stmt_verif = $conn->prepare($sql_verif);
		$existe = false;
		if ($stmt_verif) {
			$stmt_verif->bind_param("si", $email, $utilisateur_id);
			$stmt_verif->execute();
			if ($stmt_verif->get_result()->fetch_assoc()) {
				$existe = true;
			}
			$stmt_verif->close();
		}

		if ($existe) {
			ecrire_message("erreur", "Un autre compte utilise déjà cette adresse e-mail.", "compte.php", "Retour à mon compte");
		} else {
			$ok = false;
			if ($mot_de_passe !== "") {
				$hachage = hacher_mot_de_passe($mot_de_passe);
				$sql = "UPDATE utilisateur SET nom = ?, email = ?, type_profil = ?, mot_de_passe = ? WHERE id = ?";
				$stmt = $conn->prepare($sql);
				if ($stmt) {
					$stmt->bind_param("ssssi", $nom, $email, $type_profil, $hachage, $utilisateur_id);
					if ($stmt->execute()) {
						$ok = true;
					}
					$stmt->close();
				}
			} else {
				$sql = "UPDATE utilisateur SET nom = ?, email = ?, type_profil = ? WHERE id = ?";
				$stmt = $conn->prepare($sql);
				if ($stmt) {
					$stmt->bind_param("sssi", $nom, $email, $type_profil, $utilisateur_id);
					if ($stmt->execute()) {
						$ok = true;
					}
					$stmt->close();
				}
			}

			if ($ok) {
				$_SESSION["nom"] = $nom;
				ecrire_message("ok", "Votre profil a été mis à jour.", "compte.php", "Retour à mon compte");
			} else {
				ecrire_message("erreur", "La mise à jour a échoué.", "compte.php", "Retour à mon compte");
			}
		}
	}
}

$conn->close();
ecrire_pied();
?>
