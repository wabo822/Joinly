<?php
function photo_activite($activite) {
	$mots_cles = [
		"yoga" => "yoga|pilates|m[ée]ditation",
		"football" => "foot|football|futsal",
		"randonnee" => "randonn[ée]es?|balades?|trek",
		"cuisine" => "cuisine|p[âa]tisserie|d[ée]gustation|restauration|pique[ -]nique",
		"musique" => "concerts?|musique|chorale|piano|guitare|karaok[ée]",
		"photo" => "photos?|photographie|vid[ée]os?",
		"lecture" => "lecture|livres?|litt[ée]rature|biblioth[èe]que",
		"jeux" => "jeux?|[ée]checs|quiz|escape game",
		"tech" => "informatique|programmation|robotique|tech",
		"benevolat" => "b[ée]n[ée]volat|b[ée]n[ée]voles?|solidarit[ée]",
		"sport" => "sports?|tennis|basket|volley|course|natation|v[ée]lo",
		"arts" => "arts?|culture|mus[ée]es?|expositions?|th[ée][âa]tre|peinture|cin[ée]ma|danse",
		"nature" => "nature|for[êe]ts?|parcs?|jardin|plein air",
	];

	// Le titre prime sur la description, puis sur la catégorie.
	foreach (["titre", "description", "categorie_nom"] as $champ) {
		foreach ($mots_cles as $photo => $mots) {
			if (preg_match('/\b(?:' . $mots . ')\b/iu', $activite[$champ] ?? '')) {
				return "img/activites/" . $photo . ".webp";
			}
		}
	}

	if (($activite["categorie_nom"] ?? "") === "Atelier") {
		return "img/activites/photo.webp";
	}
	return "img/activites/nature.webp";
}

function ecrire_photo_activite($activite) {
	echo '<img class="photo-activite" src="' . echapper(photo_activite($activite)) . '" width="1200" height="675" loading="lazy" alt="">' . "\n";
}
