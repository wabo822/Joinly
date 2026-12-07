<?php
require "config.php";

ecrire_entete("Tableau de bord");

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!est_admin()) {
	ecrire_message("erreur", "Accès réservé à l'administrateur.", "compte.php", "Retour à mon compte");
} else {
	echo "<h1>Tableau de bord</h1>\n";
	echo "<p class=\"actions-ligne\"><a class=\"bouton bouton-secondaire\" href=\"admin.php\">Retour à l'administration</a></p>\n";

	// Totaux : COUNT(*) compte toutes les lignes, le WHERE limite le décompte.
	$res = $conn->query("SELECT
			(SELECT COUNT(*) FROM utilisateur) AS nb_utilisateurs,
			(SELECT COUNT(*) FROM utilisateur WHERE statut = 'suspendu') AS nb_suspendus,
			(SELECT COUNT(*) FROM activite) AS nb_activites,
			(SELECT COUNT(*) FROM activite WHERE date_debut > NOW()) AS nb_a_venir,
			(SELECT COUNT(*) FROM inscription) AS nb_inscriptions,
			(SELECT COUNT(*) FROM message_contact) AS nb_messages");
	$stats = null;
	if ($res) {
		$stats = $res->fetch_assoc();
	}

	// Utilisateurs par rôle : GROUP BY rassemble les lignes qui ont le même rôle.
	$nb_membres = 0;
	$nb_organisateurs = 0;
	$nb_admins = 0;
	$res_roles = $conn->query("SELECT role, COUNT(*) AS nb FROM utilisateur GROUP BY role");
	if ($res_roles) {
		$ligne = $res_roles->fetch_assoc();
		while ($ligne) {
			if ($ligne["role"] == "membre") {
				$nb_membres = $ligne["nb"] + 0;
			} else if ($ligne["role"] == "organisateur") {
				$nb_organisateurs = $ligne["nb"] + 0;
			} else if ($ligne["role"] == "admin") {
				$nb_admins = $ligne["nb"] + 0;
			}
			$ligne = $res_roles->fetch_assoc();
		}
	}
	$libelles_roles = array("Membres", "Organisateurs", "Administrateurs");
	$valeurs_roles = array($nb_membres, $nb_organisateurs, $nb_admins);

	if ($stats) {
		echo "<section class=\"grille-stats\">\n";
		echo "<article class=\"carte carte-stat\"><h2>Utilisateurs</h2><p>" . echapper($stats["nb_utilisateurs"]) . "</p></article>\n";
		echo "<article class=\"carte carte-stat\"><h2>Membres</h2><p>" . echapper($nb_membres) . "</p></article>\n";
		echo "<article class=\"carte carte-stat\"><h2>Organisateurs</h2><p>" . echapper($nb_organisateurs) . "</p></article>\n";
		echo "<article class=\"carte carte-stat\"><h2>Administrateurs</h2><p>" . echapper($nb_admins) . "</p></article>\n";
		echo "<article class=\"carte carte-stat\"><h2>Comptes suspendus</h2><p>" . echapper($stats["nb_suspendus"]) . "</p></article>\n";
		echo "<article class=\"carte carte-stat\"><h2>Activités</h2><p>" . echapper($stats["nb_activites"]) . "</p></article>\n";
		echo "<article class=\"carte carte-stat\"><h2>Activités à venir</h2><p>" . echapper($stats["nb_a_venir"]) . "</p></article>\n";
		echo "<article class=\"carte carte-stat\"><h2>Inscriptions</h2><p>" . echapper($stats["nb_inscriptions"]) . "</p></article>\n";
		echo "<article class=\"carte carte-stat\"><h2>Messages de contact</h2><p>" . echapper($stats["nb_messages"]) . "</p></article>\n";
		echo "</section>\n";
	}

	$libelles_villes = array();
	$valeurs_villes = array();
	$n_villes = 0;
	$res_villes = $conn->query("SELECT ville, COUNT(*) AS nb FROM activite GROUP BY ville ORDER BY nb DESC, ville ASC");
	if ($res_villes) {
		$ligne = $res_villes->fetch_assoc();
		while ($ligne) {
			$libelles_villes[$n_villes] = $ligne["ville"];
			$valeurs_villes[$n_villes] = $ligne["nb"] + 0;
			$n_villes = $n_villes + 1;
			$ligne = $res_villes->fetch_assoc();
		}
	}

	$libelles_mois = array();
	$valeurs_mois = array();
	$n_mois = 0;
	$res_mois = $conn->query("SELECT DATE_FORMAT(date_inscription, '%Y-%m') AS mois, COUNT(*) AS nb
		FROM inscription
		GROUP BY mois
		ORDER BY mois ASC");
	if ($res_mois) {
		$ligne = $res_mois->fetch_assoc();
		while ($ligne) {
			$libelles_mois[$n_mois] = $ligne["mois"];
			$valeurs_mois[$n_mois] = $ligne["nb"] + 0;
			$n_mois = $n_mois + 1;
			$ligne = $res_mois->fetch_assoc();
		}
	}

	echo "<noscript><p class=\"message\">Les graphiques nécessitent JavaScript. Les chiffres et les tableaux restent disponibles ci-dessous.</p></noscript>\n";
	echo "<section class=\"grille-graphiques\">\n";
	echo "<div class=\"cadre-graphique\">\n";
	echo "<h2>Utilisateurs par rôle</h2>\n";
	echo "<div class=\"boite-graphique\"><canvas id=\"graphique-roles\"></canvas></div>\n";
	echo "</div>\n";
	echo "<div class=\"cadre-graphique\">\n";
	echo "<h2>Inscriptions par mois</h2>\n";
	echo "<div class=\"boite-graphique\"><canvas id=\"graphique-mois\"></canvas></div>\n";
	echo "</div>\n";
	echo "<div class=\"cadre-graphique\">\n";
	echo "<h2>Activités par ville</h2>\n";
	echo "<div class=\"boite-graphique\"><canvas id=\"graphique-villes\"></canvas></div>\n";
	echo "</div>\n";
	echo "</section>\n";

	echo "<h2>Top 5 des activités</h2>\n";
	// LEFT JOIN : une activité sans inscrit apparaît quand même (COUNT vaut 0).
	$sql_top = "SELECT a.titre, a.ville, a.nb_places, COUNT(ins.id) AS nb_inscrits
		FROM activite a
		LEFT JOIN inscription ins ON ins.activite_id = a.id
		GROUP BY a.id, a.titre, a.ville, a.nb_places
		ORDER BY nb_inscrits DESC, a.titre ASC
		LIMIT 5";
	$res_top = $conn->query($sql_top);
	$ligne = null;
	if ($res_top) {
		$ligne = $res_top->fetch_assoc();
	}
	if ($ligne) {
		ecrire_debut_tableau(array("Activité", "Ville", "Inscrits", "Places", "Taux de remplissage"));
		while ($ligne) {
			$taux = 0;
			if (($ligne["nb_places"] + 0) > 0) {
				$taux = ($ligne["nb_inscrits"] + 0) * 100 / ($ligne["nb_places"] + 0);
			}
			echo "<tr>\n";
			echo "<td>" . echapper($ligne["titre"]) . "</td>\n";
			echo "<td>" . echapper($ligne["ville"]) . "</td>\n";
			echo "<td>" . echapper($ligne["nb_inscrits"]) . "</td>\n";
			echo "<td>" . echapper($ligne["nb_places"]) . "</td>\n";
			echo "<td>" . echapper(round($taux)) . " %</td>\n";
			echo "</tr>\n";
			$ligne = $res_top->fetch_assoc();
		}
		echo "</table>\n";
	} else {
		echo "<p>Aucune activité.</p>\n";
	}

	echo "<h2>Activités par ville</h2>\n";
	if ($n_villes == 0) {
		echo "<p>Aucune activité.</p>\n";
	} else {
		ecrire_debut_tableau(array("Ville", "Activités"));
		$i = 0;
		while ($i < $n_villes) {
			echo "<tr>\n";
			echo "<td>" . echapper($libelles_villes[$i]) . "</td>\n";
			echo "<td>" . echapper($valeurs_villes[$i]) . "</td>\n";
			echo "</tr>\n";
			$i = $i + 1;
		}
		echo "</table>\n";
	}

	echo "<h2>Inscriptions par mois</h2>\n";
	if ($n_mois == 0) {
		echo "<p>Aucune inscription.</p>\n";
	} else {
		ecrire_debut_tableau(array("Mois", "Inscriptions"));
		$i = 0;
		while ($i < $n_mois) {
			echo "<tr>\n";
			echo "<td>" . echapper($libelles_mois[$i]) . "</td>\n";
			echo "<td>" . echapper($valeurs_mois[$i]) . "</td>\n";
			echo "</tr>\n";
			$i = $i + 1;
		}
		echo "</table>\n";
	}

	// json_encode transforme un tableau PHP en texte JSON lisible par JavaScript.
	echo "<script src=\"https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js\"></script>\n";
	echo "<script>\n";
	echo "var donneesTableauBord = {\n";
	echo "roles: { libelles: " . json_encode($libelles_roles) . ", valeurs: " . json_encode($valeurs_roles) . " },\n";
	echo "mois: { libelles: " . json_encode($libelles_mois) . ", valeurs: " . json_encode($valeurs_mois) . " },\n";
	echo "villes: { libelles: " . json_encode($libelles_villes) . ", valeurs: " . json_encode($valeurs_villes) . " }\n";
	echo "};\n";
	echo "</script>\n";
	echo "<script src=\"js/dashboard.js\"></script>\n";
}

$conn->close();
ecrire_pied();
?>
