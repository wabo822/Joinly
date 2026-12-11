<?php
require "config.php";

ecrire_entete("Accueil");
?>
<section class="bandeau">
	<div class="bandeau-texte">
		<h1>Des activités à partager.</h1>
		<p>Trouvez une sortie près de chez vous, réservez votre place ou proposez une activité à votre tour.</p>
		<div class="actions">
			<a class="bouton" href="activites.php">Voir les activités</a>
			<?php if (!est_connecte()) { ?>
				<a class="bouton bouton-secondaire" href="inscription.php">Créer un compte</a>
			<?php } else if (est_organisateur()) { ?>
				<a class="bouton bouton-secondaire" href="creer_activite.php">Proposer une activité</a>
			<?php } ?>
		</div>
	</div>
	<div class="bandeau-image">
		<img src="img/accueil.webp" width="1200" height="675" alt="" fetchpriority="high">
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
</section>

<section>
	<h2>Prochaines activités</h2>
<?php
	$sql = "SELECT a.id, a.titre, a.description, a.ville, a.date_debut, a.nb_places,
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
