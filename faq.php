<?php
require "config.php";

ecrire_entete("FAQ");

echo "<h1>Questions fréquentes</h1>\n";

$sql = "SELECT question, reponse FROM faq WHERE publie = 1 ORDER BY ordre ASC, id ASC";
$resultat = $conn->query($sql);
if ($resultat && $resultat->num_rows > 0) {
	echo "<section class=\"fiche\">\n";
	$ligne = $resultat->fetch_assoc();
	while ($ligne) {
		echo "<article>\n";
		echo "<h2>" . echapper($ligne["question"]) . "</h2>\n";
		echo "<p>" . echapper($ligne["reponse"]) . "</p>\n";
		echo "</article>\n";
		$ligne = $resultat->fetch_assoc();
	}
	echo "</section>\n";
} else {
	echo "<p>Aucune question n'est publiée pour le moment.</p>\n";
}

$conn->close();
ecrire_pied();
?>
