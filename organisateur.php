<?php
require "config.php";

ecrire_entete("Espace organisateur");

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!est_organisateur()) {
	ecrire_message("erreur", "Cette page est réservée aux organisateurs.", "compte.php", "Retour à mon compte");
} else {
	$utilisateur_id = $_SESSION["utilisateur_id"] + 0;
	$id = 0;
	if (isset($_GET["id"])) {
		$id = $_GET["id"] + 0;
	}

	if ($id > 0) {
		$sql = "SELECT a.id, a.titre, a.organisateur_id, a.nb_places,
				COALESCE(SUM(ins.nb_participants), 0) AS nb_inscrits
			FROM activite a
			LEFT JOIN inscription ins ON ins.activite_id = a.id
			WHERE a.id = ?
			GROUP BY a.id, a.titre, a.organisateur_id, a.nb_places";
		$stmt = $conn->prepare($sql);
		$activite = null;
		if ($stmt) {
			$stmt->bind_param("i", $id);
			$stmt->execute();
			$activite = $stmt->get_result()->fetch_assoc();
			$stmt->close();
		}

		if (!$activite) {
			ecrire_message("erreur", "Activité introuvable.", "organisateur.php", "Retour à l'espace organisateur");
		} else if (!peut_gerer_activite($activite)) {
			ecrire_message("erreur", "Vous ne pouvez voir que les inscrits de vos propres activités.", "organisateur.php", "Retour à l'espace organisateur");
		} else {
			echo "<h1>Inscrits : " . echapper($activite["titre"]) . "</h1>\n";
			echo "<p>" . echapper($activite["nb_inscrits"]) . " inscrit(s) sur " . echapper($activite["nb_places"]) . " places.</p>\n";

			$sql_ins = "SELECT u.nom, ins.nb_participants, ins.date_inscription
				FROM inscription ins
				INNER JOIN utilisateur u ON ins.utilisateur_id = u.id
				WHERE ins.activite_id = ?
				ORDER BY ins.date_inscription ASC";
			$stmt_ins = $conn->prepare($sql_ins);
			if ($stmt_ins) {
				$stmt_ins->bind_param("i", $id);
				$stmt_ins->execute();
				$res_ins = $stmt_ins->get_result();
				$ligne = $res_ins->fetch_assoc();
				if ($ligne) {
					ecrire_debut_tableau(array("Nom", "Participants", "Date d'inscription"));
					while ($ligne) {
						echo "<tr>\n";
						echo "<td>" . echapper($ligne["nom"]) . "</td>\n";
						echo "<td>" . echapper($ligne["nb_participants"]) . "</td>\n";
						echo "<td>" . echapper($ligne["date_inscription"]) . "</td>\n";
						echo "</tr>\n";
						$ligne = $res_ins->fetch_assoc();
					}
					echo "</table>\n";
				} else {
					echo "<p>Personne n'est encore inscrit.</p>\n";
				}
				$stmt_ins->close();
			}

			echo "<p class=\"actions-ligne\">";
			echo "<a class=\"bouton bouton-secondaire\" href=\"activite.php?id=" . echapper($id) . "\">Fiche de l'activité</a> ";
			echo "<a class=\"bouton bouton-secondaire\" href=\"creer_activite.php?id=" . echapper($id) . "\">Modifier</a> ";
			echo "<a class=\"bouton bouton-secondaire\" href=\"organisateur.php\">Espace organisateur</a>";
			echo "</p>\n";
		}
	} else {
		echo "<h1>Espace organisateur</h1>\n";
		echo "<p class=\"actions-ligne\"><a class=\"bouton\" href=\"creer_activite.php\">Publier une activité</a></p>\n";
		echo "<h2>Mes activités</h2>\n";

		$sql = "SELECT a.id, a.titre, a.ville, a.date_debut, a.nb_places,
				DATE_FORMAT(a.heure_debut, '%H:%i') AS heure_debut,
				COALESCE(SUM(ins.nb_participants), 0) AS nb_inscrits
			FROM activite a
			LEFT JOIN inscription ins ON ins.activite_id = a.id
			WHERE a.organisateur_id = ?
			GROUP BY a.id, a.titre, a.ville, a.date_debut, a.heure_debut, a.nb_places
			ORDER BY a.date_debut ASC";
		$stmt = $conn->prepare($sql);
		if ($stmt) {
			$stmt->bind_param("i", $utilisateur_id);
			$stmt->execute();
			$resultat = $stmt->get_result();
			$ligne = $resultat->fetch_assoc();
			if ($ligne) {
				ecrire_debut_tableau(array("Activité", "Ville", "Date", "Inscrits", ""));
				while ($ligne) {
					echo "<tr>\n";
					echo "<td>" . echapper($ligne["titre"]) . "</td>\n";
					echo "<td>" . echapper($ligne["ville"]) . "</td>\n";
					echo "<td>" . echapper($ligne["date_debut"]) . " à " . echapper($ligne["heure_debut"]) . "</td>\n";
					echo "<td>" . echapper($ligne["nb_inscrits"]) . " / " . echapper($ligne["nb_places"]) . "</td>\n";
					echo "<td><a href=\"organisateur.php?id=" . echapper($ligne["id"]) . "\">Inscrits</a> · ";
					echo "<a href=\"activite.php?id=" . echapper($ligne["id"]) . "\">Fiche</a> · ";
					echo "<a href=\"creer_activite.php?id=" . echapper($ligne["id"]) . "\">Modifier</a> ";
					echo "<form action=\"traitement_supprimer_activite.php\" method=\"post\" class=\"form-en-ligne\">";
					champ_csrf();
					echo "<input type=\"hidden\" name=\"activite_id\" value=\"" . echapper($ligne["id"]) . "\">";
					echo "<input class=\"bouton bouton-danger\" type=\"submit\" value=\"Supprimer\">";
					echo "</form></td>\n";
					echo "</tr>\n";
					$ligne = $resultat->fetch_assoc();
				}
				echo "</table>\n";
			} else {
				echo "<p>Vous n'avez pas encore publié d'activité.</p>\n";
			}
			$stmt->close();
		}
	}
}

$conn->close();
ecrire_pied();
?>
