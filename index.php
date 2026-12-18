<?php
require "config.php";
require "recommandations.php";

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

<?php
$ids_recommandes = ecrire_recommandations($conn, 3);
$sql = "SELECT a.id, a.titre, a.description, a.ville, a.date_debut, a.nb_places,
		DATE_FORMAT(a.heure_debut, '%H:%i') AS heure_debut,
		c.nom AS categorie_nom,
		u.nom AS organisateur_nom,
		(a.nb_places - (SELECT COALESCE(SUM(i.nb_participants), 0) FROM inscription i WHERE i.activite_id = a.id)) AS places_restantes
	FROM activite a
	INNER JOIN categorie c ON a.categorie_id = c.id
	INNER JOIN utilisateur u ON a.organisateur_id = u.id
	WHERE (a.date_debut > CURDATE() OR (a.date_debut = CURDATE() AND a.heure_debut >= CURTIME()))";
if ($ids_recommandes) {
	$sql .= " AND a.id NOT IN (" . implode(",", array_map("intval", $ids_recommandes)) . ")";
}
$sql .= " ORDER BY a.date_debut ASC, a.heure_debut ASC LIMIT 3";

$resultat = $conn->query($sql);
$activites = $resultat ? $resultat->fetch_all(MYSQLI_ASSOC) : [];
$conn->close();
?>
<section class="carrousel-activites" aria-labelledby="titre-activites">
	<div class="carrousel-entete">
		<h2 id="titre-activites">Prochaines activités</h2>
		<a href="activites.php">Toutes les activités <span aria-hidden="true">↗</span></a>
	</div>
	<?php if ($activites) { ?>
		<div class="piste-activites" id="piste-activites" role="group" aria-label="Activités à parcourir">
			<?php foreach ($activites as $activite) {
				ecrire_carte_activite($activite, "h3");
			} ?>
		</div>
		<?php if (count($activites) > 1) { ?>
			<div class="carrousel-commandes" hidden>
				<button class="carrousel-fleche" type="button" data-pas="-1" aria-controls="piste-activites" aria-label="Activité précédente">←</button>
				<div class="carrousel-indicateurs" role="group" aria-label="Choisir une activité">
					<?php foreach ($activites as $activite) { ?>
						<button type="button" aria-controls="piste-activites" aria-label="<?php echo echapper($activite["titre"]); ?>"></button>
					<?php } ?>
				</div>
				<button class="carrousel-fleche" type="button" data-pas="1" aria-controls="piste-activites" aria-label="Activité suivante">→</button>
			</div>
			<?php $version_carrousel = substr(hash_file("sha256", __DIR__ . "/js/carrousel-activites.js"), 0, 12); ?>
			<script src="js/carrousel-activites.js?v=<?php echo $version_carrousel; ?>" defer></script>
		<?php } ?>
	<?php } else if (!$ids_recommandes) { ?>
		<p>Aucune activité à venir pour le moment.</p>
	<?php } ?>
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
<?php
ecrire_pied();
?>
