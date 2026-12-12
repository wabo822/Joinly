<?php
const PREFIXE_HACHAGE_LONG = "{sha384}";

function lire_mot_de_passe($valeur) {
	return is_string($valeur) ? trim($valeur) : "";
}

function preparer_mot_de_passe($mot_de_passe) {
	// Bcrypt accepte au plus 72 octets et refuse les octets nuls.
	if (strlen($mot_de_passe) > 72 || strpos($mot_de_passe, "\0") !== false) {
		return [PREFIXE_HACHAGE_LONG, base64_encode(hash("sha384", $mot_de_passe, true))];
	}
	return ["", $mot_de_passe];
}

function hacher_mot_de_passe($mot_de_passe) {
	[$prefixe, $valeur] = preparer_mot_de_passe($mot_de_passe);
	return $prefixe . password_hash($valeur, PASSWORD_BCRYPT);
}

function est_mot_de_passe_hache($valeur) {
	return strpos($valeur, PREFIXE_HACHAGE_LONG) === 0 || password_get_info($valeur)["algoName"] !== "unknown";
}

function verifier_mot_de_passe_hache($mot_de_passe, $hachage) {
	[$prefixe, $valeur] = preparer_mot_de_passe($mot_de_passe);
	return substr($hachage, 0, strlen($prefixe)) === $prefixe
		&& password_verify($valeur, substr($hachage, strlen($prefixe)));
}
