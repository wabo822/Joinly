<?php
require "config.php";

$activite_id = 0;
if (isset($_GET["id"])) {
	$activite_id = $_GET["id"] + 0;
}

if ($activite_id > 0) {
	ecrire_entete("Modifier une activité");
} else {
	ecrire_entete("Publier une activité");
}

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!est_organisateur()) {
	ecrire_message("erreur", "Seuls les organisateurs peuvent publier une activité.", "compte.php", "Retour à mon compte");
} else {
	$activite = null;
	$affiche_form = true;
	if ($activite_id > 0) {
		$sql = "SELECT id, titre, description, lieu, ville, date_debut,
				DATE_FORMAT(heure_debut, '%H:%i') AS heure_debut,
				nb_places, categorie_id, organisateur_id
			FROM activite
			WHERE id = ?";
		$stmt = $conn->prepare($sql);
		if ($stmt) {
			$stmt->bind_param("i", $activite_id);
			$stmt->execute();
			$activite = $stmt->get_result()->fetch_assoc();
			$stmt->close();
		}

		if (!$activite) {
			ecrire_message("erreur", "Activité introuvable.", "organisateur.php", "Retour à l'espace organisateur");
			$affiche_form = false;
		} else if (!peut_gerer_activite($activite)) {
			ecrire_message("erreur", "Vous ne pouvez modifier que vos propres activités.", "organisateur.php", "Retour à l'espace organisateur");
			$affiche_form = false;
		}
	}

	if ($affiche_form) {
		if ($activite) {
			echo "<h1>Modifier une activité</h1>\n";
			$titre = $activite["titre"];
			$description = $activite["description"];
			$lieu = $activite["lieu"];
			$ville = $activite["ville"];
			$date_debut = $activite["date_debut"];
			$heure_debut = $activite["heure_debut"];
			$nb_places = $activite["nb_places"];
			$categorie_choisie = $activite["categorie_id"] + 0;
			$bouton = "Enregistrer les modifications";
			$legende = "Activité";
		} else {
			echo "<h1>Publier une activité</h1>\n";
			echo "<p>Indiquez le titre, le lieu, la date, l'heure et le nombre de places. La date ne peut pas être antérieure à aujourd'hui.</p>\n";
			$titre = "";
			$description = "";
			$lieu = "";
			$ville = "";
			$date_debut = "";
			$heure_debut = "";
			$nb_places = "";
			$categorie_choisie = 0;
			$bouton = "Publier";
			$legende = "Nouvelle activité";
		}
?>
<form class="formulaire" action="traitement_creer_activite.php" method="post">
<?php
		champ_csrf();
		if ($activite) {
			echo "<input type=\"hidden\" name=\"activite_id\" value=\"" . echapper($activite["id"]) . "\">\n";
		}
?>
	<fieldset>
		<legend><?php echo echapper($legende); ?></legend>
<?php
		ecrire_champ("text", "titre", "Titre", $titre);
		ecrire_champ("textarea", "description", "Description", $description);
		ecrire_champ("text", "lieu", "Lieu", $lieu);
		ecrire_champ("text", "ville", "Ville", $ville);
		ecrire_champ("date", "date_debut", "Date", $date_debut);
		ecrire_champ("time", "heure_debut", "Heure", $heure_debut);
		ecrire_champ("number", "nb_places", "Nombre de places", $nb_places);
?>
		<div class="champ">
			<label for="categorie_id">Catégorie</label>
			<select id="categorie_id" name="categorie_id" required>
<?php
		$res_cat = $conn->query("SELECT id, nom FROM categorie ORDER BY nom ASC");
		if ($res_cat) {
			$cat = $res_cat->fetch_assoc();
			while ($cat) {
				$sel = "";
				if ($categorie_choisie != 0 && $categorie_choisie == $cat["id"]) {
					$sel = " selected";
				}
				echo "<option value=\"" . echapper($cat["id"]) . "\"" . $sel . ">" . echapper($cat["nom"]) . "</option>\n";
				$cat = $res_cat->fetch_assoc();
			}
		}
?>
			</select>
		</div>
		<input class="bouton" type="submit" value="<?php echo echapper($bouton); ?>">
	</fieldset>
</form>
<?php
	}
}

$conn->close();
ecrire_pied();
?>
