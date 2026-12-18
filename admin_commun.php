<?php
require "config.php";

function ouvrir_administration($titre) {
	if (!est_admin()) {
		http_response_code(403);
		ecrire_entete($titre);
		if (!est_connecte()) {
			ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
		} else {
			ecrire_message("erreur", "Accès réservé à l’administrateur.", "compte.php", "Retour à mon compte");
		}
		ecrire_pied();
		exit;
	}
	ecrire_entete($titre);
	if ($titre !== "Administration") {
		echo '<p><a href="admin.php">← Administration</a></p>';
	}
	echo "<h1>" . echapper($titre) . "</h1>";
	afficher_flash_admin();
}

function afficher_flash_admin() {
	if (!isset($_SESSION["flash_admin"]) || !is_array($_SESSION["flash_admin"])) {
		return;
	}
	$flash = $_SESSION["flash_admin"];
	unset($_SESSION["flash_admin"]);
	$type_flash = "erreur";
	$texte_flash = "";
	if (isset($flash["type"]) && $flash["type"] == "ok") {
		$type_flash = "ok";
	}
	if (isset($flash["texte"]) && is_string($flash["texte"])) {
		$texte_flash = $flash["texte"];
	}
	if ($texte_flash != "") {
		ecrire_message($type_flash, $texte_flash);
	}
}
