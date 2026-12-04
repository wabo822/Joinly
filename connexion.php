<?php
require "config.php";

ecrire_entete("Connexion");

if (est_connecte()) {
	ecrire_message("ok", "Vous êtes déjà connecté.", "compte.php", "Aller à mon compte");
} else {
?>
<h1>Connexion</h1>
<p>Entrez l'adresse e-mail et le mot de passe de votre compte.</p>
<form class="formulaire" action="traitement_connexion.php" method="post">
	<fieldset>
		<legend>Identifiants</legend>
<?php
	ecrire_champ("email", "email", "Adresse e-mail");
	ecrire_champ("password", "mot_de_passe", "Mot de passe");
?>
		<input class="bouton" type="submit" value="Se connecter">
	</fieldset>
</form>
<p>Pas encore de compte ? <a href="inscription.php">S'inscrire</a></p>
<?php
}

$conn->close();
ecrire_pied();
?>
