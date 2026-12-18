<?php
require "admin_commun.php";
ouvrir_administration("FAQ");

echo "<form class=\"formulaire\" action=\"traitement_admin.php\" method=\"post\">\n";
champ_csrf();
echo "<input type=\"hidden\" name=\"action\" value=\"faq_ajouter\">\n";
echo "<fieldset>\n";
echo "<legend>Ajouter une question</legend>\n";
echo "<div class=\"champ\"><label for=\"nouvelle_question\">Question</label>\n";
echo "<input type=\"text\" id=\"nouvelle_question\" name=\"question\" required></div>\n";
echo "<div class=\"champ\"><label for=\"nouvelle_reponse\">Réponse</label>\n";
echo "<textarea id=\"nouvelle_reponse\" name=\"reponse\" required></textarea></div>\n";
echo "<div class=\"champ\"><label for=\"nouvel_ordre\">Ordre</label>\n";
echo "<input type=\"number\" id=\"nouvel_ordre\" name=\"ordre\" value=\"1\" min=\"1\" required></div>\n";
echo "<div class=\"champ\"><label><input type=\"checkbox\" name=\"publie\" value=\"1\" checked> Publier</label></div>\n";
echo "<input class=\"bouton\" type=\"submit\" value=\"Ajouter\">\n";
echo "</fieldset>\n";
echo "</form>\n";

$res_faq = $conn->query("SELECT id, question, reponse, ordre, publie FROM faq ORDER BY ordre ASC, id ASC");
$faq = null;
if ($res_faq) {
	$faq = $res_faq->fetch_assoc();
}
if ($faq) {
	while ($faq) {
		$chk = "";
		if (($faq["publie"] + 0) == 1) {
			$chk = " checked";
		}
		echo "<form class=\"formulaire\" action=\"traitement_admin.php\" method=\"post\">\n";
		champ_csrf();
		echo "<input type=\"hidden\" name=\"faq_id\" value=\"" . echapper($faq["id"]) . "\">\n";
		echo "<input type=\"hidden\" name=\"action\" value=\"faq_modifier\">\n";
		echo "<fieldset>\n";
		echo "<legend>Question n°" . echapper($faq["id"]) . "</legend>\n";
		echo "<div class=\"champ\"><label>Question</label>\n";
		echo "<input type=\"text\" name=\"question\" required value=\"" . echapper($faq["question"]) . "\"></div>\n";
		echo "<div class=\"champ\"><label>Réponse</label>\n";
		echo "<textarea name=\"reponse\" required>" . echapper($faq["reponse"]) . "</textarea></div>\n";
		echo "<div class=\"champ\"><label>Ordre</label>\n";
		echo "<input type=\"number\" name=\"ordre\" min=\"1\" required value=\"" . echapper($faq["ordre"]) . "\"></div>\n";
		echo "<div class=\"champ\"><label><input type=\"checkbox\" name=\"publie\" value=\"1\"" . $chk . "> Publier</label></div>\n";
		echo "<input class=\"bouton\" type=\"submit\" value=\"Enregistrer\">\n";
		echo "</fieldset>\n";
		echo "</form>\n";
		echo "<form action=\"traitement_admin.php\" method=\"post\" class=\"form-en-ligne\">\n";
		champ_csrf();
		echo "<input type=\"hidden\" name=\"action\" value=\"faq_supprimer\">\n";
		echo "<input type=\"hidden\" name=\"faq_id\" value=\"" . echapper($faq["id"]) . "\">\n";
		echo "<input class=\"bouton bouton-danger\" type=\"submit\" value=\"Supprimer cette question\">\n";
		echo "</form>\n";
		$faq = $res_faq->fetch_assoc();
	}
} else {
	echo "<p>Aucune entrée dans la FAQ.</p>\n";
}

$conn->close();
ecrire_pied();
