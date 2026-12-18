<?php

// Lecture, contrôle et vérification des mots de passe.
// La règle de complexité ne concerne qu'un mot de passe nouveau
// (inscription ou changement). La connexion accepte les anciens mots de passe.

function lire_mot_de_passe($valeur) {
	return is_string($valeur) ? trim($valeur) : "";
}

function mot_de_passe_compatible_bcrypt($mot_de_passe) {
	// Bcrypt tronque après 72 octets et refuse les octets nuls.
	return is_string($mot_de_passe) && strlen($mot_de_passe) <= 72 && strpos($mot_de_passe, "\0") === false;
}

function regle_mot_de_passe() {
	return "Le mot de passe doit contenir au moins 8 caractères, dont une majuscule (A-Z), une minuscule (a-z), un chiffre et un caractère spécial.";
}

function message_confirmation_mot_de_passe() {
	return "Les deux saisies du mot de passe ne correspondent pas.";
}

function motif_complexite_mot_de_passe() {
	return "(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}";
}

function mot_de_passe_respecte_la_regle($mot_de_passe) {
	if (!is_string($mot_de_passe)) {
		return false;
	}
	return preg_match('/\A' . motif_complexite_mot_de_passe() . '\z/', $mot_de_passe) === 1;
}

function mot_de_passe_est_hache($stocke) {
	return is_string($stocke) && $stocke !== "" && password_get_info($stocke)["algoName"] !== "unknown";
}

// Même comparaison qu'à la connexion : hachage bcrypt, ou ancien mot de passe en clair.
function mot_de_passe_correspond($saisi, $stocke) {
	if (!is_string($saisi) || $saisi === "" || !is_string($stocke) || $stocke === "") {
		return false;
	}
	if (mot_de_passe_est_hache($stocke)) {
		return mot_de_passe_compatible_bcrypt($saisi) && password_verify($saisi, $stocke);
	}
	return hash_equals($stocke, $saisi);
}

function mot_de_passe_actuel_correct($conn, $utilisateur_id, $saisi) {
	$stocke = "";
	$stmt = $conn->prepare("SELECT mot_de_passe FROM utilisateur WHERE id = ?");
	if ($stmt) {
		$stmt->bind_param("i", $utilisateur_id);
		$stmt->execute();
		$ligne = $stmt->get_result()->fetch_assoc();
		$stmt->close();
		if ($ligne) {
			$stocke = $ligne["mot_de_passe"];
		}
	}
	return mot_de_passe_correspond($saisi, $stocke);
}

// $mode : "nouveau" (règle affichée et contrôlée), "confirmation" ou "actuel".
function ecrire_saisie_mot_de_passe($nom, $libelle, $requis, $mode) {
	$autocomplete = "new-password";
	if ($mode == "actuel") {
		$autocomplete = "current-password";
	}
	echo "<div class=\"champ\">\n";
	echo "<label for=\"" . echapper($nom) . "\">" . echapper($libelle) . "</label>\n";
	$req = "";
	if ($requis) {
		$req = " required";
	}
	$extra = "";
	if ($mode == "nouveau" || $mode == "confirmation") {
		$extra .= " aria-describedby=\"regle-mot-de-passe\"";
	}
	if ($mode == "nouveau") {
		$extra .= " minlength=\"8\" pattern=\"" . echapper(motif_complexite_mot_de_passe()) . "\"";
		$extra .= " title=\"" . echapper(regle_mot_de_passe()) . "\"";
	}
	echo "<input type=\"password\" id=\"" . echapper($nom) . "\" name=\"" . echapper($nom) . "\" autocomplete=\"" . echapper($autocomplete) . "\"" . $req . $extra . ">\n";
	if ($mode == "nouveau") {
		echo "<p class=\"regle-mot-de-passe\" id=\"regle-mot-de-passe\">" . echapper(regle_mot_de_passe()) . "</p>\n";
	}
	echo "</div>\n";
}

function ecrire_script_mot_de_passe() {
	$version = substr(hash_file("sha256", __DIR__ . "/js/mot-de-passe.js"), 0, 12);
	echo "<script src=\"js/mot-de-passe.js?v=" . $version . "\" data-message-confirmation=\"" . echapper(message_confirmation_mot_de_passe()) . "\"></script>\n";
}
