<?php
require "config.php";
ecrire_entete("Mentions légales");
ecrire_page_legale($conn, "mentions", "Mentions légales");
$conn->close();
ecrire_pied();
?>
