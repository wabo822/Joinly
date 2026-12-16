<?php
require "config.php";
require_once "verification_email.php";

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

function ecrire_formulaire_suppression_compte($id) {
	echo "<form action=\"traitement_admin.php\" method=\"post\" class=\"form-en-ligne\" onsubmit=\"return confirm('Confirmez-vous la suppression définitive de ce compte ?');\">";
	echo "<input type=\"hidden\" name=\"action\" value=\"supprimer_utilisateur\">";
	echo "<input type=\"hidden\" name=\"utilisateur_id\" value=\"" . echapper($id) . "\">";
	champ_csrf_email();
	echo "<input class=\"bouton bouton-danger\" type=\"submit\" value=\"Supprimer le compte\">";
	echo "</form>";
}

ecrire_entete("Administration");

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!est_admin()) {
	ecrire_message("erreur", "Cette page est réservée à l'administrateur.", "compte.php", "Retour à mon compte");
} else {
	$utilisateur_id = $_SESSION["utilisateur_id"] + 0;
	echo "<h1>Administration</h1>\n";
	afficher_flash_admin();
	echo "<p class=\"actions-ligne\"><a class=\"bouton\" href=\"dashboard.php\">Tableau de bord</a></p>\n";

	$res_stats = $conn->query("SELECT
			(SELECT COUNT(*) FROM utilisateur) AS nb_utilisateurs,
			(SELECT COUNT(*) FROM activite) AS nb_activites,
			(SELECT COUNT(*) FROM inscription) AS nb_inscriptions,
			(SELECT COUNT(*) FROM message_contact) AS nb_messages");
	if ($res_stats) {
		$stats = $res_stats->fetch_assoc();
		if ($stats) {
			echo "<section class=\"fiche\">\n";
			echo "<h2>Aperçu</h2>\n";
			echo "<dl>\n";
			echo "<dt>Comptes</dt><dd>" . echapper($stats["nb_utilisateurs"]) . "</dd>\n";
			echo "<dt>Activités</dt><dd>" . echapper($stats["nb_activites"]) . "</dd>\n";
			echo "<dt>Inscriptions</dt><dd>" . echapper($stats["nb_inscriptions"]) . "</dd>\n";
			echo "<dt>Messages</dt><dd>" . echapper($stats["nb_messages"]) . "</dd>\n";
			echo "</dl>\n";
			echo "</section>\n";
		}
	}

	echo "<h2>Utilisateurs et droits d'accès</h2>\n";
	$res_u = $conn->query("SELECT id, nom, email, role, type_profil, statut FROM utilisateur ORDER BY date_inscription ASC");
	if ($res_u) {
		ecrire_debut_tableau(array("Nom", "E-mail", "Rôle", "Profil", "Statut", "Actions"));
		$ligne = $res_u->fetch_assoc();
		while ($ligne) {
			echo "<tr>\n";
			echo "<td>" . echapper($ligne["nom"]) . "</td>\n";
			echo "<td>" . echapper($ligne["email"]) . "</td>\n";
			echo "<td>" . echapper($ligne["role"]) . "</td>\n";
			echo "<td>" . echapper($ligne["type_profil"]) . "</td>\n";
			echo "<td>" . echapper($ligne["statut"]) . "</td>\n";
			echo "<td>";
			if (($ligne["id"] + 0) == $utilisateur_id) {
				echo "Votre compte ";
			} else {
				$sel_membre = "";
				$sel_orga = "";
				if ($ligne["role"] == "membre") {
					$sel_membre = " selected";
				}
				if ($ligne["role"] == "organisateur") {
					$sel_orga = " selected";
				}
				echo "<form action=\"traitement_admin.php\" method=\"post\" class=\"form-en-ligne\">";
				echo "<input type=\"hidden\" name=\"action\" value=\"changer_role\">";
				echo "<input type=\"hidden\" name=\"utilisateur_id\" value=\"" . echapper($ligne["id"]) . "\">";
				echo "<select name=\"role\">";
				echo "<option value=\"membre\"" . $sel_membre . ">membre</option>";
				echo "<option value=\"organisateur\"" . $sel_orga . ">organisateur</option>";
				echo "</select> ";
				echo "<input class=\"bouton\" type=\"submit\" value=\"Enregistrer le rôle\">";
				echo "</form> ";
				if ($ligne["statut"] == "actif") {
					$action_statut = "suspendre";
					$libelle_statut = "Suspendre";
					$classe_statut = "bouton bouton-corail";
				} else {
					$action_statut = "reactiver";
					$libelle_statut = "Réactiver";
					$classe_statut = "bouton";
				}
				echo "<form action=\"traitement_admin.php\" method=\"post\" class=\"form-en-ligne\">";
				echo "<input type=\"hidden\" name=\"action\" value=\"" . $action_statut . "\">";
				echo "<input type=\"hidden\" name=\"utilisateur_id\" value=\"" . echapper($ligne["id"]) . "\">";
				echo "<input class=\"" . $classe_statut . "\" type=\"submit\" value=\"" . $libelle_statut . "\">";
				echo "</form> ";
			}
			ecrire_formulaire_suppression_compte($ligne["id"]);
			echo "</td>\n";
			echo "</tr>\n";
			$ligne = $res_u->fetch_assoc();
		}
		echo "</table>\n";
	}

	echo "<h2>Activités</h2>\n";
	$sql_a = "SELECT a.id, a.titre, a.ville, a.date_debut, a.nb_places,
			u.nom AS organisateur_nom, COUNT(ins.id) AS nb_inscrits
		FROM activite a
		INNER JOIN utilisateur u ON a.organisateur_id = u.id
		LEFT JOIN inscription ins ON ins.activite_id = a.id
		GROUP BY a.id, a.titre, a.ville, a.date_debut, a.nb_places, u.nom
		ORDER BY a.date_debut ASC";
	$res_a = $conn->query($sql_a);
	$ligne = null;
	if ($res_a) {
		$ligne = $res_a->fetch_assoc();
	}
	if ($ligne) {
		ecrire_debut_tableau(array("Activité", "Ville", "Date", "Organisateur", "Inscrits", ""));
		while ($ligne) {
			echo "<tr>\n";
			echo "<td><a href=\"activite.php?id=" . echapper($ligne["id"]) . "\">" . echapper($ligne["titre"]) . "</a></td>\n";
			echo "<td>" . echapper($ligne["ville"]) . "</td>\n";
			echo "<td>" . echapper($ligne["date_debut"]) . "</td>\n";
			echo "<td>" . echapper($ligne["organisateur_nom"]) . "</td>\n";
			echo "<td>" . echapper($ligne["nb_inscrits"]) . " / " . echapper($ligne["nb_places"]) . "</td>\n";
			echo "<td><a href=\"creer_activite.php?id=" . echapper($ligne["id"]) . "\">Modifier</a> ";
			echo "<form action=\"traitement_supprimer_activite.php\" method=\"post\" class=\"form-en-ligne\">";
			echo "<input type=\"hidden\" name=\"activite_id\" value=\"" . echapper($ligne["id"]) . "\">";
			echo "<input type=\"hidden\" name=\"retour\" value=\"admin.php\">";
			echo "<input class=\"bouton bouton-danger\" type=\"submit\" value=\"Supprimer\">";
			echo "</form></td>\n";
			echo "</tr>\n";
			$ligne = $res_a->fetch_assoc();
		}
		echo "</table>\n";
	} else {
		echo "<p>Aucune activité.</p>\n";
	}

	echo "<h2>FAQ</h2>\n";
	echo "<form class=\"formulaire\" action=\"traitement_admin.php\" method=\"post\">\n";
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
			echo "<input type=\"hidden\" name=\"action\" value=\"faq_supprimer\">\n";
			echo "<input type=\"hidden\" name=\"faq_id\" value=\"" . echapper($faq["id"]) . "\">\n";
			echo "<input class=\"bouton bouton-danger\" type=\"submit\" value=\"Supprimer cette question\">\n";
			echo "</form>\n";
			$faq = $res_faq->fetch_assoc();
		}
	} else {
		echo "<p>Aucune entrée dans la FAQ.</p>\n";
	}

	echo "<h2>CGU et mentions légales</h2>\n";
	$res_cgu = $conn->query("SELECT contenu, date_maj FROM page_legale WHERE type_page = 'cgu'");
	$cgu = null;
	if ($res_cgu) {
		$cgu = $res_cgu->fetch_assoc();
	}
	echo "<form class=\"formulaire\" action=\"traitement_admin.php\" method=\"post\">\n";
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

	echo "<h2>Messages de contact</h2>\n";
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
}

$conn->close();
ecrire_pied();
?>
