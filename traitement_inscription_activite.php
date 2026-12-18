<?php
require "config.php";

// Les réservations et les modifications de capacité verrouillent la même activité.
function enregistrer_inscription($conn, $activite_id, $action, $nombre) {
	$uid = (int) $_SESSION["utilisateur_id"];
	$conn->begin_transaction();
	try {
		$activite = $conn->execute_query(
			"SELECT organisateur_id, nb_places, TIMESTAMP(date_debut, heure_debut) < NOW() AS passee
			 FROM activite WHERE id = ? FOR UPDATE", [$activite_id]
		)->fetch_assoc();
		if (!$activite) {
			throw new DomainException("Activité introuvable.");
		}
		$inscription = $conn->execute_query(
			"SELECT id, nb_participants FROM inscription WHERE utilisateur_id = ? AND activite_id = ?",
			[$uid, $activite_id]
		)->fetch_assoc();

		if ($action === "annuler") {
			if (!$inscription) {
				throw new DomainException("Aucune inscription à annuler.");
			}
			$conn->execute_query("DELETE FROM inscription WHERE id = ?", [$inscription["id"]]);
			$nombre = (int) $inscription["nb_participants"];
			$message = $nombre === 1 ? "Inscription annulée. La place est libérée." : "Inscription annulée. Les $nombre places sont libérées.";
		} else {
			if ((int) $activite["organisateur_id"] === $uid) {
				throw new DomainException("Vous ne pouvez pas rejoindre une activité que vous organisez.");
			}
			if ($activite["passee"]) {
				throw new DomainException("Cette activité a déjà commencé.");
			}
			if ($inscription) {
				throw new DomainException("Vous êtes déjà inscrit à cette activité.");
			}
			$places_prises = $conn->execute_query(
				"SELECT COALESCE(SUM(nb_participants), 0) FROM inscription WHERE activite_id = ?", [$activite_id]
			)->fetch_row()[0];
			$reste = $activite["nb_places"] - $places_prises;
			if ($nombre > $reste) {
				throw new DomainException("Nombre de places insuffisant. Places disponibles : $reste.");
			}
			$conn->execute_query(
				"INSERT INTO inscription (utilisateur_id, activite_id, nb_participants, date_inscription) VALUES (?, ?, ?, NOW())",
				[$uid, $activite_id, $nombre]
			);
			$message = $nombre === 1 ? "Votre place est réservée." : "Les $nombre places de votre association sont réservées.";
		}
		$conn->commit();
		return $message;
	} catch (Throwable $e) {
		$conn->rollback();
		throw $e;
	}
}

ecrire_entete("Inscription à une activité");
$activite_id = filter_var($_POST["activite_id"] ?? null, FILTER_VALIDATE_INT);
$action = $_POST["action"] ?? "";
$nombre = filter_var($_POST["nb_participants"] ?? (est_association() ? null : 1), FILTER_VALIDATE_INT);
$retour = "activite.php?id=" . $activite_id;

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!csrf_valide() || $activite_id < 1 || !in_array($action, ["rejoindre", "annuler"], true)) {
	ecrire_message("erreur", "Demande invalide. Rechargez la fiche.", "activites.php", "Retour à la liste");
} else if ($action === "rejoindre" && ($nombre < 1 || (!est_association() && $nombre !== 1))) {
	ecrire_message("erreur", "Indiquez un nombre entier positif. Seules les associations peuvent réserver plusieurs places.", $retour, "Retour à la fiche");
} else {
	try {
		$message = enregistrer_inscription($conn, $activite_id, $action, $nombre);
		ecrire_message("ok", $message, $retour, "Retour à la fiche");
	} catch (DomainException $e) {
		ecrire_message("erreur", $e->getMessage(), $retour, "Retour à la fiche");
	} catch (Throwable $e) {
		error_log("JoinLy : inscription impossible (" . get_class($e) . ").");
		ecrire_message("erreur", "Impossible d’enregistrer votre demande. Réessayez.", $retour, "Retour à la fiche");
	}
}
$conn->close();
ecrire_pied();
