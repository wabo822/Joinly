<?php
require "config.php";

ecrire_entete("Déconnexion");

unset($_SESSION["utilisateur_id"]);
unset($_SESSION["nom"]);
unset($_SESSION["role"]);
session_destroy();

ecrire_message("ok", "Vous êtes déconnecté.", "index.php", "Retour à l'accueil");

$conn->close();
ecrire_pied();
?>
