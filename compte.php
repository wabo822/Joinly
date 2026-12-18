<?php
require "config.php";
require "mots_de_passe.php";

ecrire_entete("Mon compte");

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté pour voir cette page.", "connexion.php", "Se connecter");
} else {
	$utilisateur_id = $_SESSION["utilisateur_id"] + 0;

	$sql = "SELECT nom, email, role, type_profil FROM utilisateur WHERE id = ?";
	$stmt = $conn->prepare($sql);
	$utilisateur = null;
	if ($stmt) {
		$stmt->bind_param("i", $utilisateur_id);
		$stmt->execute();
		$utilisateur = $stmt->get_result()->fetch_assoc();
		$stmt->close();
	}

	if (!$utilisateur) {
		ecrire_message("erreur", "Compte introuvable.");
	} else {
		$sel_part = "";
		$sel_asso = "";
		$sel_ent = "";
		if ($utilisateur["type_profil"] == "particulier") {
			$sel_part = " selected";
		}
		if ($utilisateur["type_profil"] == "association") {
			$sel_asso = " selected";
		}
		if ($utilisateur["type_profil"] == "entreprise") {
			$sel_ent = " selected";
		}
?>
<h1>Mon compte</h1>
<p class="compte-intro">Bonjour <?php echo echapper($utilisateur["nom"]); ?>.</p>

<section class="fiche">
	<h2>Modifier mon profil</h2>
	<dl class="identite">
		<dt>Identifiant</dt><dd><?= echapper($utilisateur_id) ?></dd>
		<dt>Adresse e-mail</dt><dd><?= echapper($utilisateur["email"]) ?></dd>
	</dl>
	<p>Votre identifiant et votre adresse e-mail ne peuvent pas être modifiés.</p>
	<form class="formulaire" action="traitement_profil.php" method="post">
		<fieldset>
			<legend>Vos informations</legend>
			<?php champ_csrf(); ?>
<?php
		ecrire_champ("text", "nom", "Nom", $utilisateur["nom"]);
?>
			<div class="champ">
				<label for="type_profil">Type de profil</label>
				<select id="type_profil" name="type_profil" required>
					<option value="particulier"<?php echo $sel_part; ?>>particulier</option>
					<option value="association"<?php echo $sel_asso; ?>>association</option>
					<option value="entreprise"<?php echo $sel_ent; ?>>entreprise</option>
				</select>
			</div>
			<?php if (!est_organisateur()) { ?>
				<small>Changer de profil ne change pas votre rôle. Pour publier une activité, <a href="contact.php">contactez l’administration</a>.</small>
			<?php } ?>
			<p>Pour changer le mot de passe, indiquez le mot de passe actuel, puis saisissez le nouveau deux fois. Laissez ces champs vides pour conserver le mot de passe actuel.</p>
<?php
		ecrire_saisie_mot_de_passe("mot_de_passe_actuel", "Mot de passe actuel", false, "actuel");
		ecrire_saisie_mot_de_passe("mot_de_passe", "Nouveau mot de passe", false, "nouveau");
		ecrire_saisie_mot_de_passe("mot_de_passe_confirmation", "Confirmation du nouveau mot de passe", false, "confirmation");
?>
			<p>Le rôle (« <?php echo echapper($utilisateur["role"]); ?> ») ne peut pas être modifié ici.</p>
			<input class="bouton" type="submit" value="Enregistrer">
		</fieldset>
	</form>
	<?php ecrire_script_mot_de_passe(); ?>
</section>

<h2>Mes centres d'intérêt</h2>
<?php
		$res_int = $conn->execute_query("SELECT c.nom FROM interet i
			INNER JOIN categorie c ON c.id = i.categorie_id
			WHERE i.utilisateur_id = ?
			ORDER BY c.id", [$utilisateur_id]);
		$nom_int = $res_int ? $res_int->fetch_assoc() : null;
		if ($nom_int) {
			echo "<p class=\"pastilles-compte\">\n";
			while ($nom_int) {
				echo "<span class=\"badge\">" . echapper($nom_int["nom"]) . "</span>\n";
				$nom_int = $res_int->fetch_assoc();
			}
			echo "</p>\n";
		} else {
			echo "<p>Vous n'avez pas encore choisi de centre d'intérêt.</p>\n";
		}
		echo "<p><a class=\"bouton bouton-secondaire\" href=\"interets.php\">Modifier mes centres d'intérêt</a></p>\n";
?>

<h2>Mes inscriptions</h2>
<?php
		$sql_ins = "SELECT a.id, a.titre, a.ville, a.date_debut,
				DATE_FORMAT(a.heure_debut, '%H:%i') AS heure_debut,
				ins.nb_participants, ins.date_inscription
			FROM inscription ins
			INNER JOIN activite a ON ins.activite_id = a.id
			WHERE ins.utilisateur_id = ?
			ORDER BY a.date_debut ASC";
		$stmt_ins = $conn->prepare($sql_ins);
		if ($stmt_ins) {
			$stmt_ins->bind_param("i", $utilisateur_id);
			$stmt_ins->execute();
			$res_ins = $stmt_ins->get_result();
			$ligne = $res_ins->fetch_assoc();
			if ($ligne) {
				ecrire_debut_tableau(array("Activité", "Ville", "Date", "Places", "Inscrit le", ""));
				while ($ligne) {
					echo "<tr>\n";
					echo "<td><a href=\"activite.php?id=" . echapper($ligne["id"]) . "\">" . echapper($ligne["titre"]) . "</a></td>\n";
					echo "<td>" . echapper($ligne["ville"]) . "</td>\n";
					echo "<td>" . echapper($ligne["date_debut"]) . " à " . echapper($ligne["heure_debut"]) . "</td>\n";
					echo "<td>" . echapper($ligne["nb_participants"]) . "</td>\n";
					echo "<td>" . echapper($ligne["date_inscription"]) . "</td>\n";
					echo "<td>";
					echo "<form action=\"traitement_inscription_activite.php\" method=\"post\">";
					champ_csrf();
					echo "<input type=\"hidden\" name=\"action\" value=\"annuler\">";
					echo "<input type=\"hidden\" name=\"activite_id\" value=\"" . echapper($ligne["id"]) . "\">";
					echo "<input class=\"bouton bouton-corail\" type=\"submit\" value=\"Annuler\">";
					echo "</form>";
					echo "</td>\n";
					echo "</tr>\n";
					$ligne = $res_ins->fetch_assoc();
				}
				echo "</table>\n";
			} else {
				echo "<p>Vous n'êtes inscrit à aucune activité pour le moment.</p>\n";
			}
			$stmt_ins->close();
		}
	}
}

$conn->close();
ecrire_pied();
?>
