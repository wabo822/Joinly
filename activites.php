<?php
require "config.php";
require "recommandations.php";

ecrire_entete("Activités");

$mot_cle = is_string($_GET["mot_cle"] ?? null) ? trim($_GET["mot_cle"]) : "";
?>
<div class="entete-activites">
	<h1>Activités à venir</h1>
	<form class="formulaire-filtre" role="search" action="activites.php" method="get">
		<input type="search" id="mot_cle" name="mot_cle" aria-label="Rechercher une activité par mot-clé ou ville"
			placeholder="Activité ou ville" value="<?= echapper($mot_cle) ?>">
		<button class="bouton" type="submit">Rechercher</button>
		<?php if ($mot_cle !== "") { ?>
			<a href="activites.php">Réinitialiser</a>
		<?php } ?>
	</form>
</div>
<?php
if ($mot_cle == "") {
	ecrire_recommandations($conn, 3);
}
$recherche = "%" . $mot_cle . "%";

$sql = "SELECT a.id, a.titre, a.description, a.ville, a.date_debut, a.nb_places,
		DATE_FORMAT(a.heure_debut, '%H:%i') AS heure_debut,
		c.nom AS categorie_nom,
		u.nom AS organisateur_nom,
		(a.nb_places - (SELECT COALESCE(SUM(i.nb_participants), 0) FROM inscription i WHERE i.activite_id = a.id)) AS places_restantes
	FROM activite a
	INNER JOIN categorie c ON a.categorie_id = c.id
	INNER JOIN utilisateur u ON a.organisateur_id = u.id
	WHERE (a.date_debut > CURDATE() OR (a.date_debut = CURDATE() AND a.heure_debut >= CURTIME()))
		AND (? = '' OR a.titre LIKE ? OR a.description LIKE ? OR a.ville LIKE ?)
	ORDER BY a.date_debut ASC, a.heure_debut ASC";

$stmt = $conn->prepare($sql);
if ($stmt) {
	$stmt->bind_param("ssss", $mot_cle, $recherche, $recherche, $recherche);
	$stmt->execute();
	$resultat = $stmt->get_result();
	$ligne = $resultat->fetch_assoc();
	if ($ligne) {
		echo "<div class=\"grille-activites\">\n";
		while ($ligne) {
			ecrire_carte_activite($ligne, "h2");
			$ligne = $resultat->fetch_assoc();
		}
		echo "</div>\n";
	} else {
		echo "<p>Aucune activité ne correspond à ces critères.</p>\n";
	}
	$stmt->close();
} else {
	ecrire_message("erreur", "Impossible de charger les activités.");
}

$conn->close();
ecrire_pied();
?>
