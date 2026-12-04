<?php
require "config.php";

ecrire_entete("Inscription à une activité");

$action = "";
if (isset($_POST["action"])) {
	$action = trim($_POST["action"]);
}

$activite_id = 0;
if (isset($_POST["activite_id"])) {
	$activite_id = $_POST["activite_id"] + 0;
}

$retour = "activite.php?id=" . $activite_id;

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if ($activite_id < 1) {
	ecrire_message("erreur", "Activité manquante.", "activites.php", "Retour à la liste");
} else if ($action != "rejoindre" && $action != "annuler") {
	ecrire_message("erreur", "Action inconnue.", "activites.php", "Retour à la liste");
} else if ($action == "annuler") {
	$utilisateur_id = $_SESSION["utilisateur_id"] + 0;
	$sql = "DELETE FROM inscription WHERE utilisateur_id = ? AND activite_id = ?";
	$stmt = $conn->prepare($sql);
	if ($stmt) {
		$stmt->bind_param("ii", $utilisateur_id, $activite_id);
		$stmt->execute();
		if ($stmt->affected_rows > 0) {
			ecrire_message("ok", "Votre inscription a été annulée. La place est de nouveau disponible.", $retour, "Retour à la fiche");
		} else {
			ecrire_message("erreur", "Aucune inscription à annuler n'a été trouvée.", $retour, "Retour à la fiche");
		}
		$stmt->close();
	} else {
		ecrire_message("erreur", "Impossible d'annuler l'inscription.", $retour, "Retour à la fiche");
	}
} else {
	$utilisateur_id = $_SESSION["utilisateur_id"] + 0;

	$sql = "SELECT a.id, a.organisateur_id,
			(a.date_debut < CURDATE()) AS est_passee,
			(a.nb_places - (SELECT COUNT(*) FROM inscription i WHERE i.activite_id = a.id)) AS places_restantes
		FROM activite a
		WHERE a.id = ?";
	$stmt = $conn->prepare($sql);
	$activite = null;
	if ($stmt) {
		$stmt->bind_param("i", $activite_id);
		$stmt->execute();
		$activite = $stmt->get_result()->fetch_assoc();
		$stmt->close();
	}

	if (!$activite) {
		ecrire_message("erreur", "Activité introuvable.", $retour, "Retour à la fiche");
	} else if (($activite["organisateur_id"] + 0) == $utilisateur_id) {
		ecrire_message("erreur", "Vous ne pouvez pas rejoindre une activité que vous organisez.", $retour, "Retour à la fiche");
	} else if (($activite["est_passee"] + 0) == 1) {
		ecrire_message("erreur", "Cette activité est déjà passée.", $retour, "Retour à la fiche");
	} else if (($activite["places_restantes"] + 0) <= 0) {
		ecrire_message("erreur", "Il n'y a plus de place disponible.", $retour, "Retour à la fiche");
	} else {
		$sql_deja = "SELECT id FROM inscription WHERE utilisateur_id = ? AND activite_id = ?";
		$stmt_deja = $conn->prepare($sql_deja);
		$deja = false;
		if ($stmt_deja) {
			$stmt_deja->bind_param("ii", $utilisateur_id, $activite_id);
			$stmt_deja->execute();
			if ($stmt_deja->get_result()->fetch_assoc()) {
				$deja = true;
			}
			$stmt_deja->close();
		}

		if ($deja) {
			ecrire_message("erreur", "Vous êtes déjà inscrit à cette activité.", $retour, "Retour à la fiche");
		} else {
			$sql_ins = "INSERT INTO inscription (utilisateur_id, activite_id, date_inscription) VALUES (?, ?, NOW())";
			$stmt_ins = $conn->prepare($sql_ins);
			if ($stmt_ins) {
				$stmt_ins->bind_param("ii", $utilisateur_id, $activite_id);
				if ($stmt_ins->execute()) {
					ecrire_message("ok", "Votre inscription à l'activité a bien été enregistrée.", $retour, "Retour à la fiche");
				} else {
					ecrire_message("erreur", "Impossible d'enregistrer l'inscription.", $retour, "Retour à la fiche");
				}
				$stmt_ins->close();
			} else {
				ecrire_message("erreur", "Impossible d'enregistrer l'inscription.", $retour, "Retour à la fiche");
			}
		}
	}
}

$conn->close();
ecrire_pied();
?>
