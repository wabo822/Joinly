<?php
require "config.php";

ecrire_entete("Contact");

if (isset($_POST["nom"]) && $_POST["nom"] != ""
	&& isset($_POST["email"]) && $_POST["email"] != ""
	&& isset($_POST["message"]) && $_POST["message"] != "") {

	$nom = trim($_POST["nom"]);
	$email = trim($_POST["email"]);
	$message = trim($_POST["message"]);

	$sql = "INSERT INTO message_contact (nom, email, message, date_envoi) VALUES (?, ?, ?, NOW())";
	$stmt = $conn->prepare($sql);
	if ($stmt) {
		$stmt->bind_param("sss", $nom, $email, $message);
		if ($stmt->execute()) {
			ecrire_message("ok", "Votre message a bien été enregistré. Merci.", "index.php", "Retour à l'accueil");
		} else {
			ecrire_message("erreur", "L'envoi a échoué. Merci de réessayer.", "contact.php", "Retour au formulaire");
		}
		$stmt->close();
	} else {
		ecrire_message("erreur", "L'envoi a échoué. Merci de réessayer.", "contact.php", "Retour au formulaire");
	}
} else {
	ecrire_message("erreur", "Tous les champs sont obligatoires. Merci de remplir le formulaire.", "contact.php", "Retour au formulaire");
}

$conn->close();
ecrire_pied();
?>
