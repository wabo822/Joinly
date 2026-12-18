<?php
require "admin_commun.php";
ouvrir_administration("Messages de contact");

$res_m = $conn->query("SELECT nom, email, message, date_envoi FROM message_contact ORDER BY date_envoi DESC");
$ligne = null;
if ($res_m) {
	$ligne = $res_m->fetch_assoc();
}
if ($ligne) {
	ecrire_debut_tableau(array("Date", "Nom", "E-mail", "Message"));
	while ($ligne) {
		echo "<tr>\n";
		echo "<td>" . echapper($ligne["date_envoi"]) . "</td>\n";
		echo "<td>" . echapper($ligne["nom"]) . "</td>\n";
		echo "<td>" . echapper($ligne["email"]) . "</td>\n";
		echo "<td>" . echapper($ligne["message"]) . "</td>\n";
		echo "</tr>\n";
		$ligne = $res_m->fetch_assoc();
	}
	echo "</table>\n";
} else {
	echo "<p>Aucun message pour le moment.</p>\n";
}

$conn->close();
ecrire_pied();
