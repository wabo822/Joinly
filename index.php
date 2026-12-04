<?php
require "config.php";

ecrire_entete("Accueil");
?>
<section class="bandeau">
	<h1>Trouver et organiser des activités, simplement</h1>
	<p>JoinLy rassemble les organisateurs et les participants au même endroit. Parcourez les sorties près de chez vous, réservez une place, ou proposez la vôtre.</p>
	<div class="actions">
		<a class="bouton" href="activites.php">Voir les activités</a>
		<a class="bouton bouton-secondaire" href="inscription.php">Créer un compte</a>
	</div>
</section>

<section class="bloc-intro">
	<article>
		<h2>Comment ça marche ?</h2>
		<ol>
			<li>Créez un compte (particulier, association ou entreprise).</li>
			<li>Recherchez une activité avec un mot-clé.</li>
			<li>Inscrivez-vous tant qu'il reste des places.</li>
			<li>Si vous êtes organisateur, publiez une activité et suivez la liste des inscrits.</li>
		</ol>
	</article>
	<aside>
		<h2>Cette version</h2>
		<p>Version simplifiée réalisée pour le cours APP Info : HTML, CSS, PHP et MySQL. Pas de paiement en ligne, pas de carte, pas de messagerie.</p>
	</aside>
</section>

<section>
	<h2>Prochaines activités</h2>
<?php
$sql = "SELECT a.id, a.titre, a.ville, a.date_debut, a.nb_places,
		DATE_FORMAT(a.heure_debut, '%H:%i') AS heure_debut,
		c.nom AS categorie_nom,
		u.nom AS organisateur_nom,
		(a.nb_places - (SELECT COUNT(*) FROM inscription i WHERE i.activite_id = a.id)) AS places_restantes
	FROM activite a
	INNER JOIN categorie c ON a.categorie_id = c.id
	INNER JOIN utilisateur u ON a.organisateur_id = u.id
	WHERE a.date_debut >= CURDATE()
	ORDER BY a.date_debut ASC, a.heure_debut ASC
	LIMIT 3";

$resultat = $conn->query($sql);
if ($resultat && $resultat->num_rows > 0) {
	echo "<div class=\"grille-activites\">\n";
	$ligne = $resultat->fetch_assoc();
	while ($ligne) {
		ecrire_carte_activite($ligne, "h3");
		$ligne = $resultat->fetch_assoc();
	}
	echo "</div>\n";
} else {
	echo "<p>Aucune activité à venir pour le moment.</p>\n";
}

$conn->close();
?>
	<p class="actions-ligne"><a class="bouton bouton-secondaire" href="activites.php">Toutes les activités</a></p>
</section>
<?php
ecrire_pied();
?>
