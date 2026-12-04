<?php
require "config.php";

ecrire_entete("Inscription");
?>
<h1>Créer un compte</h1>
<p>Tous les champs sont obligatoires. Choisissez votre profil, puis votre rôle sur le site.</p>

<form class="formulaire" action="traitement_inscription.php" method="post">
	<fieldset>
		<legend>Vos informations</legend>
<?php
ecrire_champ("text", "nom", "Nom");
ecrire_champ("email", "email", "Adresse e-mail");
ecrire_champ("password", "mot_de_passe", "Mot de passe");
?>
		<div class="champ">
			<label for="type_profil">Type de profil</label>
			<select id="type_profil" name="type_profil" required>
				<option value="particulier">Particulier</option>
				<option value="association">Association</option>
				<option value="entreprise">Entreprise</option>
			</select>
		</div>
		<div class="champ">
			<label for="role">Rôle</label>
			<select id="role" name="role" required>
				<option value="membre">Participant</option>
				<option value="organisateur">Organisateur</option>
			</select>
		</div>
		<input class="bouton" type="submit" value="Créer mon compte">
	</fieldset>
</form>
<p>Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
<?php
$conn->close();
ecrire_pied();
?>
