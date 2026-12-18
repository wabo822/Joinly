<?php
require "config.php";

ecrire_entete("Fiche activité");

$id = 0;
if (isset($_GET["id"])) {
	$id = $_GET["id"] + 0;
}

if ($id < 1) {
	ecrire_message("erreur", "Activité introuvable.", "activites.php", "Retour à la liste");
	$conn->close();
	ecrire_pied();
	exit;
}

$sql = "SELECT a.id, a.titre, a.description, a.lieu, a.ville, a.date_debut, a.nb_places,
		DATE_FORMAT(a.heure_debut, '%H:%i') AS heure_debut,
		a.organisateur_id,
		(TIMESTAMP(a.date_debut, a.heure_debut) < NOW()) AS est_passee,
		c.nom AS categorie_nom,
		u.nom AS organisateur_nom,
		(a.nb_places - (SELECT COALESCE(SUM(i.nb_participants), 0) FROM inscription i WHERE i.activite_id = a.id)) AS places_restantes
	FROM activite a
	INNER JOIN categorie c ON a.categorie_id = c.id
	INNER JOIN utilisateur u ON a.organisateur_id = u.id
	WHERE a.id = ?";

$stmt = $conn->prepare($sql);
$activite = null;
if ($stmt) {
	$stmt->bind_param("i", $id);
	$stmt->execute();
	$activite = $stmt->get_result()->fetch_assoc();
	$stmt->close();
}

if (!$activite) {
	ecrire_message("erreur", "Activité introuvable.", "activites.php", "Retour à la liste");
	$conn->close();
	ecrire_pied();
	exit;
}

// Vérifie si l'utilisateur est déjà inscrit.
$inscription = null;
if (est_connecte()) {
	$inscription = $conn->execute_query(
		"SELECT nb_participants FROM inscription WHERE utilisateur_id = ? AND activite_id = ?",
		[$_SESSION["utilisateur_id"], $id]
	)->fetch_assoc();
}

$est_orga = peut_gerer_activite($activite);
?>
<article class="fiche">
	<?php ecrire_photo_activite($activite); ?>
	<p><span class="badge"><?php echo echapper($activite["categorie_nom"]); ?></span></p>
	<h1><?php echo echapper($activite["titre"]); ?></h1>
	<p><?php echo echapper($activite["description"]); ?></p>
	<dl>
		<dt>Lieu</dt>
		<dd><?php echo echapper($activite["lieu"]); ?>, <?php echo echapper($activite["ville"]); ?></dd>
		<dt>Date</dt>
		<dd><?php echo echapper($activite["date_debut"]); ?> à <?php echo echapper($activite["heure_debut"]); ?></dd>
		<dt>Organisateur</dt>
		<dd><?php echo echapper($activite["organisateur_nom"]); ?></dd>
		<dt>Places</dt>
		<dd class="places"><?php echo echapper($activite["places_restantes"]); ?> restantes sur <?php echo echapper($activite["nb_places"]); ?></dd>
	</dl>
	<div class="actions-ligne">
<?php
if ($est_orga) {
	echo "<a class=\"bouton bouton-secondaire\" href=\"organisateur.php?id=" . echapper($activite["id"]) . "\">Voir les inscrits</a>\n";
	echo "<a class=\"bouton bouton-secondaire\" href=\"creer_activite.php?id=" . echapper($activite["id"]) . "\">Modifier</a>\n";
} else if (!est_connecte()) {
	echo "<p>Connectez-vous pour rejoindre cette activité.</p>\n";
	echo "<a class=\"bouton\" href=\"connexion.php\">Connexion</a>\n";
} else if ($inscription) { ?>
		<form action="traitement_inscription_activite.php" method="post">
			<?php champ_csrf(); ?>
			<input type="hidden" name="action" value="annuler">
			<input type="hidden" name="activite_id" value="<?= echapper($id) ?>">
			<p>Places réservées : <strong><?= echapper($inscription["nb_participants"]) ?></strong></p>
			<button class="bouton bouton-corail" type="submit">Annuler mon inscription</button>
		</form>
<?php } else if ($activite["est_passee"]) { ?>
		<p class="message">Cette activité a déjà commencé.</p>
<?php } else if ($activite["places_restantes"] <= 0) { ?>
		<p class="message">Cette activité est complète.</p>
<?php } else { ?>
		<form action="traitement_inscription_activite.php" method="post">
			<?php champ_csrf(); ?>
			<input type="hidden" name="action" value="rejoindre">
			<input type="hidden" name="activite_id" value="<?= echapper($id) ?>">
			<?php if (est_association()) { ?>
				<div class="champ">
					<label for="nb_participants">Nombre de participants de l’association</label>
					<input type="number" name="nb_participants" id="nb_participants" min="1"
						max="<?= echapper($activite["places_restantes"]) ?>" required>
					<small>Indiquez le nombre total de personnes, vous compris si vous participez.</small>
				</div>
			<?php } ?>
			<button class="bouton" type="submit">Rejoindre cette activité</button>
		</form>
<?php }
?>
	</div>
</article>
<p class="actions-ligne"><a class="bouton bouton-secondaire" href="activites.php">Retour à la liste</a></p>
<?php
$conn->close();
ecrire_pied();
?>
