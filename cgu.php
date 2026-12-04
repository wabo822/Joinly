<?php
require "config.php";
ecrire_entete("Conditions générales d'utilisation");
ecrire_page_legale($conn, "cgu", "Conditions générales d'utilisation");
$conn->close();
ecrire_pied();
?>
