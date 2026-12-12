<?php
require "config.php";
require "mots_de_passe.php";

ecrire_entete("Connexion");

$mot_de_passe = lire_mot_de_passe($_POST["mot_de_passe"] ?? null);
if (isset($_POST["email"]) && $_POST["email"] != "" && $mot_de_passe !== "") {

	$email = trim($_POST["email"]);

	$sql = "SELECT id, nom, mot_de_passe, role, statut FROM utilisateur WHERE email = ?";
	$stmt = $conn->prepare($sql);
	$ligne = null;
	if ($stmt) {
		$stmt->bind_param("s", $email);
		$stmt->execute();
		$ligne = $stmt->get_result()->fetch_assoc();
		$stmt->close();
	}

	$est_hache = $ligne && est_mot_de_passe_hache($ligne["mot_de_passe"]);
	$mot_de_passe_valide = $ligne && ($est_hache
		? verifier_mot_de_passe_hache($mot_de_passe, $ligne["mot_de_passe"])
		: hash_equals($ligne["mot_de_passe"], $mot_de_passe));

	if ($mot_de_passe_valide && $ligne["statut"] == "actif") {
		if (!$est_hache) {
			$hachage = hacher_mot_de_passe($mot_de_passe);
			// Ne pas écraser un changement de mot de passe concurrent.
			$migration = $conn->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id = ? AND BINARY mot_de_passe = ? AND statut = 'actif'");
			$migration->bind_param("sis", $hachage, $ligne["id"], $ligne["mot_de_passe"]);
			$migration->execute();
			$migration->close();
		}
		$_SESSION["utilisateur_id"] = $ligne["id"];
		$_SESSION["nom"] = $ligne["nom"];
		$_SESSION["role"] = $ligne["role"];
		ecrire_message("ok", "Connexion réussie. Bienvenue, " . $ligne["nom"] . ".", "activites.php", "Voir les activités");
	} else if ($mot_de_passe_valide) {
		ecrire_message("erreur", "Ce compte est suspendu. Contactez l'administrateur.", "connexion.php", "Retour à la connexion");
	} else {
		ecrire_message("erreur", "Adresse e-mail ou mot de passe incorrect.", "connexion.php", "Retour à la connexion");
	}
} else {
	ecrire_message("erreur", "Merci de renseigner l'adresse e-mail et le mot de passe.", "connexion.php", "Retour à la connexion");
}

$conn->close();
ecrire_pied();
?>
