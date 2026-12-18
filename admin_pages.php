<?php
require "admin_commun.php";
ouvrir_administration("CGU et mentions légales");

$res_cgu = $conn->query("SELECT contenu, date_maj FROM page_legale WHERE type_page = 'cgu'");
$cgu = null;
if ($res_cgu) {
	$cgu = $res_cgu->fetch_assoc();
}
echo "<form class=\"formulaire\" action=\"traitement_admin.php\" method=\"post\">\n";
champ_csrf();
echo "<input type=\"hidden\" name=\"action\" value=\"page_legale\">\n";
echo "<input type=\"hidden\" name=\"type_page\" value=\"cgu\">\n";
echo "<fieldset>\n";
echo "<legend>Conditions générales d'utilisation</legend>\n";
if ($cgu) {
	echo "<p>Dernière mise à jour : " . echapper($cgu["date_maj"]) . "</p>\n";
	$contenu_cgu = $cgu["contenu"];
} else {
	$contenu_cgu = "";
}
echo "<div class=\"champ\"><label for=\"contenu_cgu\">Contenu</label>\n";
echo "<textarea id=\"contenu_cgu\" name=\"contenu\" required>" . echapper($contenu_cgu) . "</textarea></div>\n";
echo "<input class=\"bouton\" type=\"submit\" value=\"Publier\">\n";
echo "</fieldset>\n";
echo "</form>\n";

$res_mentions = $conn->query("SELECT contenu, date_maj FROM page_legale WHERE type_page = 'mentions'");
$mentions = null;
if ($res_mentions) {
	$mentions = $res_mentions->fetch_assoc();
}
echo "<form class=\"formulaire\" action=\"traitement_admin.php\" method=\"post\">\n";
champ_csrf();
echo "<input type=\"hidden\" name=\"action\" value=\"page_legale\">\n";
echo "<input type=\"hidden\" name=\"type_page\" value=\"mentions\">\n";
echo "<fieldset>\n";
echo "<legend>Mentions légales</legend>\n";
if ($mentions) {
	echo "<p>Dernière mise à jour : " . echapper($mentions["date_maj"]) . "</p>\n";
	$contenu_mentions = $mentions["contenu"];
} else {
	$contenu_mentions = "";
}
echo "<div class=\"champ\"><label for=\"contenu_mentions\">Contenu</label>\n";
echo "<textarea id=\"contenu_mentions\" name=\"contenu\" required>" . echapper($contenu_mentions) . "</textarea></div>\n";
echo "<input class=\"bouton\" type=\"submit\" value=\"Publier\">\n";
echo "</fieldset>\n";
echo "</form>\n";

$conn->close();
ecrire_pied();
