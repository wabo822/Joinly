<?php
require "config.php";
require "verification_email.php";

function ids_categories_post() {
	$ids = [];
	$bruts = [];
	if (isset($_POST["categories"]) && is_array($_POST["categories"])) {
		$bruts = array_values($_POST["categories"]);
	}
	$i = 0;
	while ($i < count($bruts)) {
		$brut = $bruts[$i];
		if (is_string($brut) && preg_match("/^[0-9]+$/", $brut)) {
			$ids[(int) $brut] = true;
		}
		$i = $i + 1;
	}
	return $ids;
}

function categories_valides($conn, $ids) {
	$valides = [];
	$liste = array_keys($ids);
	if (count($liste) > 50) {
		$liste = array_slice($liste, 0, 50);
	}
	if (count($liste) === 0) {
		return $valides;
	}
	$marqueurs = implode(",", array_fill(0, count($liste), "?"));
	$res = $conn->execute_query("SELECT id FROM categorie WHERE id IN (" . $marqueurs . ")", $liste);
	$ligne = $res->fetch_assoc();
	while ($ligne) {
		$valides[] = (int) $ligne["id"];
		$ligne = $res->fetch_assoc();
	}
	return $valides;
}

function lire_categories($conn) {
	$categories = [];
	$res = $conn->query("SELECT id, nom FROM categorie ORDER BY id ASC");
	if ($res) {
		$ligne = $res->fetch_assoc();
		while ($ligne) {
			$categories[] = $ligne;
			$ligne = $res->fetch_assoc();
		}
	}
	return $categories;
}

function lire_selection($conn, $utilisateur_id) {
	$ids = [];
	$res = $conn->execute_query("SELECT categorie_id FROM interet WHERE utilisateur_id = ?", [$utilisateur_id]);
	$ligne = $res->fetch_assoc();
	while ($ligne) {
		$ids[(int) $ligne["categorie_id"]] = true;
		$ligne = $res->fetch_assoc();
	}
	return $ids;
}

function enregistrer_interets($conn, $utilisateur_id, $ids) {
	$conn->begin_transaction();
	try {
		$conn->execute_query("DELETE FROM interet WHERE utilisateur_id = ?", [$utilisateur_id]);
		$i = 0;
		while ($i < count($ids)) {
			$conn->execute_query(
				"INSERT INTO interet (utilisateur_id, categorie_id) VALUES (?, ?)",
				[$utilisateur_id, $ids[$i]]
			);
			$i = $i + 1;
		}
		$conn->execute_query("UPDATE utilisateur SET interets_choisis_le = NOW() WHERE id = ?", [$utilisateur_id]);
		$conn->commit();
	} catch (Throwable $e) {
		$conn->rollback();
		throw $e;
	}
}

ecrire_entete("Centres d'intérêt");

if (!est_connecte()) {
	echo "<h1>Centres d'intérêt</h1>\n";
	ecrire_message("erreur", "Connectez-vous pour choisir vos centres d'intérêt.", "connexion.php", "Se connecter");
} else {
	$utilisateur_id = $_SESSION["utilisateur_id"] + 0;
	$compte = $conn->execute_query("SELECT interets_choisis_le FROM utilisateur WHERE id = ?", [$utilisateur_id])->fetch_assoc();
	if (!$compte) {
		ecrire_message("erreur", "Compte introuvable.", "connexion.php", "Se connecter");
	} else {
		$onboarding = $compte["interets_choisis_le"] === null;
		$erreur = "";
		$termine = false;
		if ($_SERVER["REQUEST_METHOD"] === "POST") {
			if (!csrf_email_valide()) {
				$erreur = "Formulaire expiré. Réessayez depuis cette page.";
			} else {
				$action = $_POST["action"] ?? "";
				if (!is_string($action)) {
					$action = "";
				}
				try {
					if ($action === "passer" && $onboarding) {
						$conn->execute_query(
							"UPDATE utilisateur SET interets_choisis_le = NOW() WHERE id = ? AND interets_choisis_le IS NULL",
							[$utilisateur_id]
						);
						ecrire_message("ok", "Étape passée. Vous pourrez indiquer vos centres d'intérêt depuis votre compte.", "activites.php", "Voir les activités");
						$termine = true;
					} else if ($action === "passer") {
						ecrire_message("ok", "Cette étape est déjà terminée.", "activites.php", "Voir les activités");
						$termine = true;
					} else if ($action === "enregistrer") {
						$valides = categories_valides($conn, ids_categories_post());
						if ($onboarding && count($valides) === 0) {
							$erreur = "Choisissez au moins un centre d'intérêt, ou passez cette étape.";
						} else {
							enregistrer_interets($conn, $utilisateur_id, $valides);
							if ($onboarding) {
								ecrire_message("ok", "Vos centres d'intérêt sont enregistrés.", "activites.php", "Voir les activités");
							} else {
								ecrire_message("ok", "Vos centres d'intérêt sont enregistrés.", "compte.php", "Retour à mon compte");
							}
							$termine = true;
						}
					} else {
						$erreur = "Action inconnue.";
					}
				} catch (Throwable $e) {
					error_log("Joinly : enregistrement des centres d'intérêt impossible (" . get_class($e) . ").");
					$erreur = "Enregistrement impossible. Réessayez plus tard.";
				}
			}
		}

		if (!$termine) {
			if ($erreur !== "") {
				ecrire_message("erreur", $erreur);
			}
			$categories = lire_categories($conn);
			if ($_SERVER["REQUEST_METHOD"] === "POST") {
				$selection = ids_categories_post();
			} else {
				$selection = lire_selection($conn, $utilisateur_id);
			}
			if ($onboarding) {
				$titre = "Choisissez vos centres d'intérêt";
				$sous_titre = "Pour de meilleures recommandations d'activités.";
			} else {
				$titre = "Vos centres d'intérêt";
				$sous_titre = "Ils servent à vous proposer des activités.";
			}
			echo "<div class=\"ecran-interets\">\n";
			echo "<h1>" . echapper($titre) . "</h1>\n";
			echo "<p class=\"sous-titre\">" . echapper($sous_titre) . "</p>\n";
			if (count($categories) === 0) {
				echo "<p>Aucune catégorie n'est disponible pour le moment.</p>\n";
			}
			echo "<form class=\"formulaire-interets\" method=\"post\" action=\"interets.php\">\n";
			champ_csrf_email();
			echo "<div class=\"pastilles\">\n";
			$i = 0;
			while ($i < count($categories)) {
				$cat = $categories[$i];
				$coche = "";
				if (isset($selection[(int) $cat["id"]])) {
					$coche = " checked";
				}
				echo "<label class=\"pastille\">";
				echo "<input type=\"checkbox\" name=\"categories[]\" value=\"" . echapper($cat["id"]) . "\"" . $coche . ">";
				echo "<span>" . echapper($cat["nom"]) . "</span>";
				echo "</label>\n";
				$i = $i + 1;
			}
			echo "</div>\n";
			echo "<div class=\"barre-onboarding\">\n";
			if ($onboarding) {
				echo "<button class=\"bouton\" type=\"submit\" name=\"action\" value=\"enregistrer\" id=\"bouton-suivant\">Suivant</button>\n";
				echo "<button class=\"bouton bouton-secondaire\" type=\"submit\" name=\"action\" value=\"passer\">Passer</button>\n";
			} else {
				echo "<button class=\"bouton\" type=\"submit\" name=\"action\" value=\"enregistrer\" id=\"bouton-suivant\" data-facultatif=\"1\">Enregistrer</button>\n";
				echo "<a class=\"bouton bouton-secondaire\" href=\"compte.php\">Retour</a>\n";
			}
			echo "</div>\n";
			echo "</form>\n";
			echo "</div>\n";
			$version_js = substr(hash_file("sha256", __DIR__ . "/js/interets.js"), 0, 12);
			echo "<script src=\"js/interets.js?v=" . $version_js . "\"></script>\n";
		}
	}
}

$conn->close();
ecrire_pied();
