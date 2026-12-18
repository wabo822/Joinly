<?php
require "admin_commun.php";
ouvrir_administration("Activités");

$sql_a = "SELECT a.id, a.titre, a.ville, a.date_debut, a.nb_places,
		u.nom AS organisateur_nom, COALESCE(SUM(ins.nb_participants), 0) AS nb_inscrits
	FROM activite a
	INNER JOIN utilisateur u ON a.organisateur_id = u.id
	LEFT JOIN inscription ins ON ins.activite_id = a.id
	GROUP BY a.id, a.titre, a.ville, a.date_debut, a.nb_places, u.nom
	ORDER BY a.date_debut ASC";
$res_a = $conn->query($sql_a);
$ligne = null;
if ($res_a) {
	$ligne = $res_a->fetch_assoc();
}
if ($ligne) {
	ecrire_debut_tableau(array("Activité", "Ville", "Date", "Organisateur", "Inscrits", ""));
	while ($ligne) {
		echo "<tr>\n";
		echo "<td><a href=\"activite.php?id=" . echapper($ligne["id"]) . "\">" . echapper($ligne["titre"]) . "</a></td>\n";
		echo "<td>" . echapper($ligne["ville"]) . "</td>\n";
		echo "<td>" . echapper($ligne["date_debut"]) . "</td>\n";
		echo "<td>" . echapper($ligne["organisateur_nom"]) . "</td>\n";
		echo "<td>" . echapper($ligne["nb_inscrits"]) . " / " . echapper($ligne["nb_places"]) . "</td>\n";
		echo "<td><a href=\"creer_activite.php?id=" . echapper($ligne["id"]) . "\">Modifier</a> ";
		echo "<form action=\"traitement_supprimer_activite.php\" method=\"post\" class=\"form-en-ligne\">";
		champ_csrf();
		echo "<input type=\"hidden\" name=\"activite_id\" value=\"" . echapper($ligne["id"]) . "\">";
		echo "<input type=\"hidden\" name=\"retour\" value=\"admin_activites.php\">";
		echo "<input class=\"bouton bouton-danger\" type=\"submit\" value=\"Supprimer\">";
		echo "</form></td>\n";
		echo "</tr>\n";
		$ligne = $res_a->fetch_assoc();
	}
	echo "</table>\n";
} else {
	echo "<p>Aucune activité.</p>\n";
}

$conn->close();
ecrire_pied();
