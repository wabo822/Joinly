<?php
require "config.php";

ecrire_entete("Contact");
?>
<h1>Contact</h1>
<p>Vous pouvez nous écrire au moyen de ce formulaire. Tous les champs sont obligatoires.</p>

<form class="formulaire" action="traitement_contact.php" method="post">
	<fieldset>
		<legend>Votre message</legend>
<?php
ecrire_champ("text", "nom", "Nom");
ecrire_champ("email", "email", "Adresse e-mail");
ecrire_champ("textarea", "message", "Message");
?>
		<input class="bouton" type="submit" value="Envoyer">
	</fieldset>
</form>
<?php
$conn->close();
ecrire_pied();
?>
