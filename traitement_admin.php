<?php
require "config.php";
require_once "verification_email.php";

function rediriger_flash_admin($type, $texte) {
	$_SESSION["flash_admin"] = array("type" => $type, "texte" => $texte);
	header("Location: admin.php", true, 303);
	exit;
}

function id_utilisateur_poste() {
	if (!isset($_POST["utilisateur_id"]) || !is_string($_POST["utilisateur_id"])) {
		return 0;
	}
	$brut = trim($_POST["utilisateur_id"]);
	$filtre = filter_var($brut, FILTER_VALIDATE_INT);
	if ($filtre === false || $filtre < 1 || $filtre > 2147483647) {
		return 0;
	}
	return $filtre;
}

// Retire les lignes qui référencent le compte, puis le compte.
// activite.organisateur_id est ON DELETE RESTRICT : les activités créées
// doivent partir avant l'utilisateur, avec leurs inscriptions.
function supprimer_compte_et_donnees($conn, $cible_id) {
	try {
		$conn->begin_transaction();
		$compte = $conn->execute_query(
			"SELECT id, nom FROM utilisateur WHERE id = ? FOR UPDATE",
			array($cible_id)
		)->fetch_assoc();
		if (!$compte) {
			$conn->rollback();
			return array("ok" => false, "message" => "Compte introuvable.");
		}

		$conn->execute_query(
			"DELETE inscription FROM inscription
				INNER JOIN activite ON inscription.activite_id = activite.id
				WHERE activite.organisateur_id = ?",
			array($cible_id)
		);
		$conn->execute_query(
			"DELETE FROM activite WHERE organisateur_id = ?",
			array($cible_id)
		);
		$conn->execute_query(
			"DELETE FROM inscription WHERE utilisateur_id = ?",
			array($cible_id)
		);
		$conn->execute_query(
			"DELETE FROM interet WHERE utilisateur_id = ?",
			array($cible_id)
		);
		$conn->execute_query(
			"DELETE FROM verification_email WHERE utilisateur_id = ?",
			array($cible_id)
		);
		$conn->execute_query(
			"DELETE FROM utilisateur WHERE id = ?",
			array($cible_id)
		);
		if ($conn->affected_rows != 1) {
			$conn->rollback();
			return array("ok" => false, "message" => "Compte introuvable.");
		}
		$conn->commit();
		return array(
			"ok" => true,
			"message" => "Le compte de " . $compte["nom"] . " a été supprimé."
		);
	} catch (Throwable $e) {
		try {
			$conn->rollback();
		} catch (Throwable $rollback_erreur) {
			error_log("Joinly : annulation de la suppression impossible (" . get_class($rollback_erreur) . ").");
		}
		error_log("Joinly : suppression de compte impossible (" . get_class($e) . ").");
		return array("ok" => false, "message" => "La suppression a échoué.");
	}
}

function traiter_suppression_compte($conn) {
	if (!est_connecte()) {
		ecrire_entete("Administration");
		ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
		$conn->close();
		ecrire_pied();
		exit;
	}
	if (!est_admin()) {
		ecrire_entete("Administration");
		ecrire_message("erreur", "Cette page est réservée à l'administrateur.", "compte.php", "Retour à mon compte");
		$conn->close();
		ecrire_pied();
		exit;
	}
	if (!csrf_email_valide()) {
		rediriger_flash_admin("erreur", "Formulaire expiré. Rechargez la page et réessayez.");
	}

	$cible_id = id_utilisateur_poste();
	$admin_id = $_SESSION["utilisateur_id"] + 0;
	if ($cible_id < 1) {
		rediriger_flash_admin("erreur", "L'identifiant du compte n'est pas valide.");
	}
	if ($cible_id == $admin_id) {
		rediriger_flash_admin("erreur", "Vous ne pouvez pas supprimer votre propre compte.");
	}

	$resultat = supprimer_compte_et_donnees($conn, $cible_id);
	if ($resultat["ok"]) {
		rediriger_flash_admin("ok", $resultat["message"]);
	}
	rediriger_flash_admin("erreur", $resultat["message"]);
}

if (isset($_POST["action"]) && is_string($_POST["action"]) && trim($_POST["action"]) == "supprimer_utilisateur") {
	traiter_suppression_compte($conn);
}

ecrire_entete("Administration");

$action = "";
if (isset($_POST["action"])) {
	$action = trim($_POST["action"]);
}

if (!est_connecte()) {
	ecrire_message("erreur", "Vous devez être connecté.", "connexion.php", "Se connecter");
} else if (!est_admin()) {
	ecrire_message("erreur", "Cette page est réservée à l'administrateur.", "compte.php", "Retour à mon compte");
} else {
	$admin_id = $_SESSION["utilisateur_id"] + 0;
	$ok = false;
	$message = "Action inconnue.";

	if ($action == "changer_role") {
		$cible_id = 0;
		$role = "";
		if (isset($_POST["utilisateur_id"])) {
			$cible_id = $_POST["utilisateur_id"] + 0;
		}
		if (isset($_POST["role"])) {
			$role = trim($_POST["role"]);
		}
		if ($cible_id == $admin_id) {
			$message = "Vous ne pouvez pas modifier votre propre rôle.";
		} else if ($role != "membre" && $role != "organisateur") {
			$message = "Le rôle choisi n'est pas valide.";
		} else if ($cible_id < 1) {
			$message = "Compte introuvable.";
		} else {
			$sql = "UPDATE utilisateur SET role = ? WHERE id = ? AND role <> 'admin'";
			$stmt = $conn->prepare($sql);
			if ($stmt) {
				$stmt->bind_param("si", $role, $cible_id);
				if ($stmt->execute()) {
					$ok = true;
					$message = "Le rôle a été mis à jour.";
				} else {
					$message = "La mise à jour a échoué.";
				}
				$stmt->close();
			} else {
				$message = "La mise à jour a échoué.";
			}
		}
	} else if ($action == "suspendre" || $action == "reactiver") {
		$cible_id = 0;
		if (isset($_POST["utilisateur_id"])) {
			$cible_id = $_POST["utilisateur_id"] + 0;
		}
		$statut = "suspendu";
		if ($action == "reactiver") {
			$statut = "actif";
		}
		if ($cible_id == $admin_id) {
			$message = "Vous ne pouvez pas suspendre votre propre compte.";
		} else if ($cible_id < 1) {
			$message = "Compte introuvable.";
		} else {
			$sql = "UPDATE utilisateur SET statut = ? WHERE id = ? AND role <> 'admin'";
			$stmt = $conn->prepare($sql);
			if ($stmt) {
				$stmt->bind_param("si", $statut, $cible_id);
				if ($stmt->execute()) {
					$ok = true;
					if ($action == "suspendre") {
						$message = "Le compte a été suspendu.";
					} else {
						$message = "Le compte a été réactivé.";
					}
				} else {
					$message = "La mise à jour a échoué.";
				}
				$stmt->close();
			} else {
				$message = "La mise à jour a échoué.";
			}
		}
	} else if ($action == "faq_ajouter") {
		if (isset($_POST["question"]) && $_POST["question"] != ""
			&& isset($_POST["reponse"]) && $_POST["reponse"] != ""
			&& isset($_POST["ordre"]) && $_POST["ordre"] != "") {
			$question = trim($_POST["question"]);
			$reponse = trim($_POST["reponse"]);
			$ordre = $_POST["ordre"] + 0;
			$publie = 0;
			if (isset($_POST["publie"]) && $_POST["publie"] == "1") {
				$publie = 1;
			}
			if ($ordre < 1) {
				$ordre = 1;
			}
			$sql = "INSERT INTO faq (question, reponse, ordre, publie) VALUES (?, ?, ?, ?)";
			$stmt = $conn->prepare($sql);
			if ($stmt) {
				$stmt->bind_param("ssii", $question, $reponse, $ordre, $publie);
				if ($stmt->execute()) {
					$ok = true;
					$message = "La question a été ajoutée.";
				} else {
					$message = "L'ajout a échoué.";
				}
				$stmt->close();
			} else {
				$message = "L'ajout a échoué.";
			}
		} else {
			$message = "La question, la réponse et l'ordre sont obligatoires.";
		}
	} else if ($action == "faq_modifier") {
		$faq_id = 0;
		if (isset($_POST["faq_id"])) {
			$faq_id = $_POST["faq_id"] + 0;
		}
		if ($faq_id < 1
			|| !(isset($_POST["question"]) && $_POST["question"] != "")
			|| !(isset($_POST["reponse"]) && $_POST["reponse"] != "")
			|| !(isset($_POST["ordre"]) && $_POST["ordre"] != "")) {
			$message = "Tous les champs de la question sont obligatoires.";
		} else {
			$question = trim($_POST["question"]);
			$reponse = trim($_POST["reponse"]);
			$ordre = $_POST["ordre"] + 0;
			$publie = 0;
			if (isset($_POST["publie"]) && $_POST["publie"] == "1") {
				$publie = 1;
			}
			if ($ordre < 1) {
				$ordre = 1;
			}
			$sql = "UPDATE faq SET question = ?, reponse = ?, ordre = ?, publie = ? WHERE id = ?";
			$stmt = $conn->prepare($sql);
			if ($stmt) {
				$stmt->bind_param("ssiii", $question, $reponse, $ordre, $publie, $faq_id);
				if ($stmt->execute()) {
					$ok = true;
					$message = "La question a été mise à jour.";
				} else {
					$message = "La mise à jour a échoué.";
				}
				$stmt->close();
			} else {
				$message = "La mise à jour a échoué.";
			}
		}
	} else if ($action == "faq_supprimer") {
		$faq_id = 0;
		if (isset($_POST["faq_id"])) {
			$faq_id = $_POST["faq_id"] + 0;
		}
		if ($faq_id < 1) {
			$message = "Question introuvable.";
		} else {
			$sql = "DELETE FROM faq WHERE id = ?";
			$stmt = $conn->prepare($sql);
			if ($stmt) {
				$stmt->bind_param("i", $faq_id);
				if ($stmt->execute()) {
					$ok = true;
					$message = "La question a été supprimée.";
				} else {
					$message = "La suppression a échoué.";
				}
				$stmt->close();
			} else {
				$message = "La suppression a échoué.";
			}
		}
	} else if ($action == "page_legale") {
		$type_page = "";
		if (isset($_POST["type_page"])) {
			$type_page = trim($_POST["type_page"]);
		}
		$contenu = "";
		if (isset($_POST["contenu"])) {
			$contenu = trim($_POST["contenu"]);
		}
		if (($type_page != "cgu" && $type_page != "mentions") || $contenu == "") {
			$message = "Le type de page ou le contenu n'est pas valide.";
		} else {
			$sql = "INSERT INTO page_legale (type_page, contenu, date_maj)
				VALUES (?, ?, NOW())
				ON DUPLICATE KEY UPDATE contenu = VALUES(contenu), date_maj = NOW()";
			$stmt = $conn->prepare($sql);
			if ($stmt) {
				$stmt->bind_param("ss", $type_page, $contenu);
				if ($stmt->execute()) {
					$ok = true;
					$message = "La page a été publiée.";
				} else {
					$message = "La publication a échoué.";
				}
				$stmt->close();
			} else {
				$message = "La publication a échoué.";
			}
		}
	}

	if ($ok) {
		ecrire_message("ok", $message, "admin.php", "Retour à l'administration");
	} else {
		ecrire_message("erreur", $message, "admin.php", "Retour à l'administration");
	}
}

$conn->close();
ecrire_pied();
?>
