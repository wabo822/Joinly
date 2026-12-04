<?php
require "config.php";

$activite_id = 0;
if (isset($_POST["activite_id"]) && $_POST["activite_id"] != "") {
	$activite_id = $_POST["activite_id"] + 0;
}

if ($activite_id > 0) {
	ecrire_entete("Modifier une activité");
	$retour_form = "creer_activite.php?id=" . $activite_id;
} else {
	ecrire_entete("Publier une activité");
	$retour_form = "creer_activite.php";
}

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!est_organisateur()) {
	ecrire_message("erreur", "Seuls les organisateurs peuvent publier une activité.", "compte.php", "Retour à mon compte");
} else if (!(isset($_POST["titre"]) && $_POST["titre"] != ""
	&& isset($_POST["description"]) && $_POST["description"] != ""
	&& isset($_POST["lieu"]) && $_POST["lieu"] != ""
	&& isset($_POST["ville"]) && $_POST["ville"] != ""
	&& isset($_POST["date_debut"]) && $_POST["date_debut"] != ""
	&& isset($_POST["heure_debut"]) && $_POST["heure_debut"] != ""
	&& isset($_POST["nb_places"]) && $_POST["nb_places"] != ""
	&& isset($_POST["categorie_id"]) && $_POST["categorie_id"] != "")) {
	ecrire_message("erreur", "Tous les champs sont obligatoires. Merci de remplir le formulaire.", $retour_form, "Retour au formulaire");
} else {
	$titre = trim($_POST["titre"]);
	$description = trim($_POST["description"]);
	$lieu = trim($_POST["lieu"]);
	$ville = trim($_POST["ville"]);
	$date_debut = trim($_POST["date_debut"]);
	$heure_debut = trim($_POST["heure_debut"]);
	$nb_places = $_POST["nb_places"] + 0;
	$categorie_id = $_POST["categorie_id"] + 0;
	$organisateur_id = $_SESSION["utilisateur_id"] + 0;

	if ($nb_places < 1) {
		ecrire_message("erreur", "Le nombre de places doit être au moins égal à 1.", $retour_form, "Retour au formulaire");
	} else if ($date_debut < date("Y-m-d")) {
		ecrire_message("erreur", "La date de l'activité ne peut pas être antérieure à aujourd'hui.", $retour_form, "Retour au formulaire");
	} else if ($activite_id > 0) {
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
			ecrire_message("erreur", "Activité introuvable.", "organisateur.php", "Retour à l'espace organisateur");
		} else if (!peut_gerer_activite($activite)) {
			ecrire_message("erreur", "Vous ne pouvez modifier que vos propres activités.", "organisateur.php", "Retour à l'espace organisateur");
		} else {
			$sql_nb = "SELECT COUNT(*) AS nb FROM inscription WHERE activite_id = ?";
			$stmt_nb = $conn->prepare($sql_nb);
			$nb_inscrits = 0;
			if ($stmt_nb) {
				$stmt_nb->bind_param("i", $activite_id);
				$stmt_nb->execute();
				$ligne_nb = $stmt_nb->get_result()->fetch_assoc();
				if ($ligne_nb) {
					$nb_inscrits = $ligne_nb["nb"] + 0;
				}
				$stmt_nb->close();
			}

			if ($nb_places < $nb_inscrits) {
				ecrire_message("erreur", "Le nombre de places ne peut pas être inférieur au nombre d'inscrits déjà enregistrés.", $retour_form, "Retour au formulaire");
			} else {
				$sql_up = "UPDATE activite
					SET titre = ?, description = ?, lieu = ?, ville = ?, date_debut = ?, heure_debut = ?, nb_places = ?, categorie_id = ?
					WHERE id = ?";
				$stmt_up = $conn->prepare($sql_up);
				if ($stmt_up) {
					$stmt_up->bind_param("ssssssiii", $titre, $description, $lieu, $ville, $date_debut, $heure_debut, $nb_places, $categorie_id, $activite_id);
					if ($stmt_up->execute()) {
						ecrire_message("ok", "L'activité a bien été mise à jour.", "activite.php?id=" . $activite_id, "Voir la fiche");
					} else {
						ecrire_message("erreur", "Erreur lors de l'enregistrement.", $retour_form, "Retour au formulaire");
					}
					$stmt_up->close();
				} else {
					ecrire_message("erreur", "Erreur lors de l'enregistrement.", $retour_form, "Retour au formulaire");
				}
			}
		}
	} else {
		$sql = "INSERT INTO activite
			(titre, description, lieu, ville, date_debut, heure_debut, nb_places, categorie_id, organisateur_id, date_creation)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
		$stmt = $conn->prepare($sql);
		if ($stmt) {
			$stmt->bind_param("ssssssiii", $titre, $description, $lieu, $ville, $date_debut, $heure_debut, $nb_places, $categorie_id, $organisateur_id);
			if ($stmt->execute()) {
				ecrire_message("ok", "L'activité a bien été publiée.", "activite.php?id=" . $conn->insert_id, "Voir la fiche");
			} else {
				ecrire_message("erreur", "Erreur lors de l'enregistrement.", "creer_activite.php", "Retour au formulaire");
			}
			$stmt->close();
		} else {
			ecrire_message("erreur", "Erreur lors de l'enregistrement.", "creer_activite.php", "Retour au formulaire");
		}
	}
}

$conn->close();
ecrire_pied();
?>
