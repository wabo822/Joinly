<?php
require "admin_commun.php";
ouvrir_administration("Utilisateurs et droits d'accès");

function ecrire_formulaire_suppression_compte($id) {
	echo "<form action=\"traitement_admin.php\" method=\"post\" class=\"form-en-ligne\" onsubmit=\"return confirm('Confirmez-vous la suppression définitive de ce compte ?');\">";
	echo "<input type=\"hidden\" name=\"action\" value=\"supprimer_utilisateur\">";
	echo "<input type=\"hidden\" name=\"utilisateur_id\" value=\"" . echapper($id) . "\">";
	champ_csrf();
	echo "<input class=\"bouton bouton-danger\" type=\"submit\" value=\"Supprimer le compte\">";
	echo "</form>";
}

$utilisateur_id = (int) $_SESSION["utilisateur_id"];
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
			champ_csrf();
			echo "<input type=\"hidden\" name=\"action\" value=\"changer_role\">";
			echo "<input type=\"hidden\" name=\"utilisateur_id\" value=\"" . echapper($ligne["id"]) . "\">";
			echo "<select name=\"role\" aria-label=\"Rôle de " . echapper($ligne["nom"]) . "\">";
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
			champ_csrf();
			echo "<input type=\"hidden\" name=\"action\" value=\"" . $action_statut . "\">";
			echo "<input type=\"hidden\" name=\"utilisateur_id\" value=\"" . echapper($ligne["id"]) . "\">";
			echo "<input class=\"" . $classe_statut . "\" type=\"submit\" value=\"" . $libelle_statut . "\">";
			echo "</form> ";
		}
		if ((int) $ligne["id"] !== $utilisateur_id) {
			ecrire_formulaire_suppression_compte($ligne["id"]);
		}
		echo "</td>\n";
		echo "</tr>\n";
		$ligne = $res_u->fetch_assoc();
	}
	echo "</table>\n";
}

$conn->close();
ecrire_pied();
