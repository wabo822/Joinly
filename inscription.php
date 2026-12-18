<?php
require "config.php";
require "mots_de_passe.php";

ecrire_entete("Inscription");
?>
<h1>Créer un compte</h1>
<p>Tous les champs sont obligatoires. Après l’inscription, vous recevrez un code par e-mail pour activer votre compte.</p>

<form class="formulaire" action="traitement_inscription.php" method="post">
	<fieldset>
		<legend>Vos informations</legend>
		<?php champ_csrf(); ?>
<?php
ecrire_champ("text", "nom", "Nom");
ecrire_champ("email", "email", "Adresse e-mail");
ecrire_saisie_mot_de_passe("mot_de_passe", "Mot de passe", true, "nouveau");
ecrire_saisie_mot_de_passe("mot_de_passe_confirmation", "Confirmation du mot de passe", true, "confirmation");
?>
		<div class="champ">
			<label for="type_profil">Type de profil</label>
			<select id="type_profil" name="type_profil" required>
				<option value="particulier">Particulier</option>
				<option value="association">Association</option>
				<option value="entreprise">Entreprise</option>
			</select>
		</div>
		<p class="aide-association">Une association peut organiser des activités et inscrire plusieurs participants à une sortie.</p>
		<div class="champ choix-role">
			<label for="role">Rôle</label>
			<select id="role" name="role" required>
				<option value="membre">Participant</option>
				<option value="organisateur">Organisateur et participant</option>
			</select>
		</div>
		<input class="bouton" type="submit" value="Créer mon compte">
	</fieldset>
</form>
<?php ecrire_script_mot_de_passe(); ?>
<p>Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
<?php
$conn->close();
ecrire_pied();
?>
