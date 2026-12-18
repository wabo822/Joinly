<?php
require "config.php";

ecrire_entete("Supprimer une activité");

$retour = "organisateur.php";
if (isset($_POST["retour"]) && $_POST["retour"] == "admin_activites.php") {
	$retour = "admin_activites.php";
}

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!est_organisateur()) {
	ecrire_message("erreur", "Action non autorisée.", "index.php", "Retour à l'accueil");
} else if (!csrf_valide()) {
	ecrire_message("erreur", "Formulaire expiré.", $retour, "Retour");
} else if (!(isset($_POST["activite_id"]) && $_POST["activite_id"] != "")) {
	ecrire_message("erreur", "Activité manquante.", $retour, "Retour");
} else {
	$activite_id = $_POST["activite_id"] + 0;

	$sql = "SELECT id, organisateur_id FROM activite WHERE id = ?";
	$stmt = $conn->prepare($sql);
	$activite = null;
	if ($stmt) {
		$stmt->bind_param("i", $activite_id);
		$stmt->execute();
		$activite = $stmt->get_result()->fetch_assoc();
		$stmt->close();
	}

	if (!$activite) {
		ecrire_message("erreur", "Activité introuvable.", $retour, "Retour");
	} else if (!peut_gerer_activite($activite)) {
		ecrire_message("erreur", "Vous ne pouvez supprimer que vos propres activités.", "organisateur.php", "Retour à l'espace organisateur");
	} else {
		$sql_del = "DELETE FROM activite WHERE id = ?";
		$stmt_del = $conn->prepare($sql_del);
		if ($stmt_del) {
			$stmt_del->bind_param("i", $activite_id);
			if ($stmt_del->execute()) {
				ecrire_message("ok", "L'activité et ses inscriptions ont été supprimées.", $retour, "Retour");
			} else {
				ecrire_message("erreur", "La suppression a échoué.", $retour, "Retour");
			}
			$stmt_del->close();
		} else {
			ecrire_message("erreur", "La suppression a échoué.", $retour, "Retour");
		}
	}
}

$conn->close();
ecrire_pied();
?>
