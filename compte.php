<?php
require "config.php";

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
	<form class="formulaire" action="traitement_profil.php" method="post">
		<fieldset>
			<legend>Vos informations</legend>
<?php
		ecrire_champ("text", "nom", "Nom", $utilisateur["nom"]);
		ecrire_champ("email", "email", "Adresse e-mail", $utilisateur["email"]);
?>
			<div class="champ">
				<label for="type_profil">Type de profil</label>
				<select id="type_profil" name="type_profil" required>
					<option value="particulier"<?php echo $sel_part; ?>>particulier</option>
					<option value="association"<?php echo $sel_asso; ?>>association</option>
					<option value="entreprise"<?php echo $sel_ent; ?>>entreprise</option>
				</select>
			</div>
<?php
		ecrire_champ("password", "mot_de_passe", "Nouveau mot de passe (facultatif)", "", false);
?>
			<p>Le rôle (« <?php echo echapper($utilisateur["role"]); ?> ») ne peut pas être modifié ici.</p>
			<input class="bouton" type="submit" value="Enregistrer">
		</fieldset>
	</form>
</section>

<h2>Mes inscriptions</h2>
<?php
		$sql_ins = "SELECT a.id, a.titre, a.ville, a.date_debut,
				DATE_FORMAT(a.heure_debut, '%H:%i') AS heure_debut,
				ins.date_inscription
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
				ecrire_debut_tableau(array("Activité", "Ville", "Date", "Inscrit le", ""));
				while ($ligne) {
					echo "<tr>\n";
					echo "<td><a href=\"activite.php?id=" . echapper($ligne["id"]) . "\">" . echapper($ligne["titre"]) . "</a></td>\n";
					echo "<td>" . echapper($ligne["ville"]) . "</td>\n";
					echo "<td>" . echapper($ligne["date_debut"]) . " à " . echapper($ligne["heure_debut"]) . "</td>\n";
					echo "<td>" . echapper($ligne["date_inscription"]) . "</td>\n";
					echo "<td>";
					echo "<form action=\"traitement_inscription_activite.php\" method=\"post\">";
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
