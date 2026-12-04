<?php
require "config.php";

ecrire_entete("Connexion");

if (isset($_POST["email"]) && $_POST["email"] != ""
	&& isset($_POST["mot_de_passe"]) && $_POST["mot_de_passe"] != "") {

	$email = trim($_POST["email"]);
	$mot_de_passe = trim($_POST["mot_de_passe"]);

	$sql = "SELECT id, nom, mot_de_passe, role, statut FROM utilisateur WHERE email = ?";
	$stmt = $conn->prepare($sql);
	$ligne = null;
	if ($stmt) {
		$stmt->bind_param("s", $email);
		$stmt->execute();
		$ligne = $stmt->get_result()->fetch_assoc();
		$stmt->close();
	}

	if ($ligne && $ligne["mot_de_passe"] == $mot_de_passe && $ligne["statut"] == "actif") {
		$_SESSION["utilisateur_id"] = $ligne["id"];
		$_SESSION["nom"] = $ligne["nom"];
		$_SESSION["role"] = $ligne["role"];
		ecrire_message("ok", "Connexion réussie. Bienvenue, " . $ligne["nom"] . ".", "activites.php", "Voir les activités");
	} else if ($ligne && $ligne["mot_de_passe"] == $mot_de_passe) {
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
