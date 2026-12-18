<?php

// Activités encore ouvertes : pas commencées, avec une place, ni créées ni déjà rejointes.
function sql_activites_ouvertes() {
	return "SELECT a.id, a.titre, a.description, a.ville, a.date_debut, a.nb_places,
			DATE_FORMAT(a.heure_debut, '%H:%i') AS heure_debut,
			c.nom AS categorie_nom,
			u.nom AS organisateur_nom,
			(a.nb_places - (SELECT COALESCE(SUM(i.nb_participants), 0) FROM inscription i WHERE i.activite_id = a.id)) AS places_restantes
		FROM activite a
		INNER JOIN categorie c ON a.categorie_id = c.id
		INNER JOIN utilisateur u ON a.organisateur_id = u.id
		WHERE (a.date_debut > CURDATE() OR (a.date_debut = CURDATE() AND a.heure_debut >= CURTIME()))
			AND a.organisateur_id <> ?
			AND NOT EXISTS (
				SELECT 1 FROM inscription deja
				WHERE deja.activite_id = a.id AND deja.utilisateur_id = ?
			)
			AND (a.nb_places - (SELECT COALESCE(SUM(places.nb_participants), 0) FROM inscription places WHERE places.activite_id = a.id)) > 0";
}

function lire_activites_preparees($conn, $sql, $params) {
	$activites = [];
	$res = $conn->execute_query($sql, $params);
	if ($res) {
		$ligne = $res->fetch_assoc();
		while ($ligne) {
			$activites[] = $ligne;
			$ligne = $res->fetch_assoc();
		}
	}
	return $activites;
}

function utilisateur_a_des_interets($conn, $utilisateur_id) {
	$res = $conn->execute_query("SELECT 1 FROM interet WHERE utilisateur_id = ? LIMIT 1", [$utilisateur_id]);
	return $res && $res->fetch_row();
}

// Correspondances d'abord (une activité n'a qu'une catégorie, donc 0 ou 1), puis la date la plus proche.
function activites_selon_interets($conn, $utilisateur_id, $limite) {
	$sql = sql_activites_ouvertes() . "
			AND EXISTS (
				SELECT 1 FROM interet it
				WHERE it.utilisateur_id = ? AND it.categorie_id = a.categorie_id
			)
		ORDER BY (
				SELECT COUNT(*) FROM interet it2
				WHERE it2.utilisateur_id = ? AND it2.categorie_id = a.categorie_id
			) DESC, a.date_debut ASC, a.heure_debut ASC
		LIMIT " . $limite;
	return lire_activites_preparees($conn, $sql, [$utilisateur_id, $utilisateur_id, $utilisateur_id, $utilisateur_id]);
}

// Secours : les plus suivies, puis la date la plus proche.
function activites_populaires($conn, $utilisateur_id, $limite) {
	$sql = sql_activites_ouvertes() . "
		ORDER BY (
				SELECT COALESCE(SUM(pop.nb_participants), 0) FROM inscription pop WHERE pop.activite_id = a.id
			) DESC, a.date_debut ASC, a.heure_debut ASC
		LIMIT " . $limite;
	return lire_activites_preparees($conn, $sql, [$utilisateur_id, $utilisateur_id]);
}

function recommandations_pour($conn, $utilisateur_id, $limite) {
	$limite = (int) $limite;
	if ($limite < 1) {
		$limite = 3;
	}
	if ($limite > 12) {
		$limite = 12;
	}
	if (utilisateur_a_des_interets($conn, $utilisateur_id)) {
		$activites = activites_selon_interets($conn, $utilisateur_id, $limite);
		if ($activites) {
			return ["mode" => "interets", "activites" => $activites];
		}
		return ["mode" => "sans_correspondance", "activites" => activites_populaires($conn, $utilisateur_id, $limite)];
	}
	return ["mode" => "sans_interet", "activites" => activites_populaires($conn, $utilisateur_id, $limite)];
}

function ecrire_recommandations($conn, $limite) {
	$ids = [];
	if (!est_connecte()) {
		return $ids;
	}
	$utilisateur_id = $_SESSION["utilisateur_id"] + 0;
	$pack = recommandations_pour($conn, $utilisateur_id, $limite);
	if (!$pack["activites"]) {
		return $ids;
	}
	if ($pack["mode"] == "interets") {
		$titre = "Recommandé pour vous";
		$texte = "Selon vos centres d'intérêt, en commençant par les activités les plus proches.";
		$lien = "Mes centres d'intérêt";
	} else if ($pack["mode"] == "sans_correspondance") {
		$titre = "À découvrir";
		$texte = "Aucune activité ouverte ne correspond à vos centres d'intérêt. Voici les plus suivies.";
		$lien = "Mes centres d'intérêt";
	} else {
		$titre = "À découvrir";
		$texte = "Choisissez des centres d'intérêt pour affiner ces suggestions. En attendant, voici des activités à venir, les plus suivies d'abord.";
		$lien = "Choisir mes centres d'intérêt";
	}
	echo "<section class=\"recommandations\" aria-labelledby=\"titre-recommandations\">\n";
	echo "<div class=\"carrousel-entete\">\n";
	echo "<h2 id=\"titre-recommandations\">" . echapper($titre) . "</h2>\n";
	echo "<a href=\"interets.php\">" . echapper($lien) . "</a>\n";
	echo "</div>\n";
	echo "<p>" . echapper($texte) . "</p>\n";
	echo "<div class=\"grille-activites\">\n";
	$i = 0;
	while ($i < count($pack["activites"])) {
		$activite = $pack["activites"][$i];
		ecrire_carte_activite($activite, "h3");
		$ids[] = (int) $activite["id"];
		$i = $i + 1;
	}
	echo "</div>\n";
	echo "</section>\n";
	return $ids;
}
