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
		(a.date_debut < CURDATE()) AS est_passee,
		c.nom AS categorie_nom,
		u.nom AS organisateur_nom,
		(a.nb_places - (SELECT COUNT(*) FROM inscription i WHERE i.activite_id = a.id)) AS places_restantes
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
$deja_inscrit = false;
if (est_connecte()) {
	$uid = $_SESSION["utilisateur_id"] + 0;
	$sql_ins = "SELECT id FROM inscription WHERE utilisateur_id = ? AND activite_id = ?";
	$stmt_ins = $conn->prepare($sql_ins);
	if ($stmt_ins) {
		$stmt_ins->bind_param("ii", $uid, $id);
		$stmt_ins->execute();
		if ($stmt_ins->get_result()->fetch_assoc()) {
			$deja_inscrit = true;
		}
		$stmt_ins->close();
	}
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
} else if ($deja_inscrit) {
	echo "<form action=\"traitement_inscription_activite.php\" method=\"post\">\n";
	echo "<input type=\"hidden\" name=\"action\" value=\"annuler\">\n";
	echo "<input type=\"hidden\" name=\"activite_id\" value=\"" . echapper($activite["id"]) . "\">\n";
	echo "<input class=\"bouton bouton-corail\" type=\"submit\" value=\"Annuler mon inscription\">\n";
	echo "</form>\n";
} else if ($activite["places_restantes"] + 0 <= 0) {
	echo "<p class=\"message\">Cette activité est complète.</p>\n";
} else if ($activite["est_passee"] + 0 == 1) {
	echo "<p class=\"message\">Cette activité est déjà passée.</p>\n";
} else {
	echo "<form action=\"traitement_inscription_activite.php\" method=\"post\">\n";
	echo "<input type=\"hidden\" name=\"action\" value=\"rejoindre\">\n";
	echo "<input type=\"hidden\" name=\"activite_id\" value=\"" . echapper($activite["id"]) . "\">\n";
	echo "<input class=\"bouton\" type=\"submit\" value=\"Rejoindre cette activité\">\n";
	echo "</form>\n";
}
?>
	</div>
</article>
<p class="actions-ligne"><a class="bouton bouton-secondaire" href="activites.php">Retour à la liste</a></p>
<?php
$conn->close();
ecrire_pied();
?>
