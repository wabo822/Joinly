
<?php

/**
 * Fonction de recherche Joinly
 *
 * Permet de rechercher des activités par :
 * - Nom
 * - Catégorie
 * - Ville
 *
 * Affiche uniquement les activités :
 * - Ouvertes aux inscriptions
 * - Non terminées
 * - Ayant encore des places disponibles
 */

function rechercherActivites(
    array $activites,
    string $recherche = '',
    string $categorie = ''
): array {

    $resultats = [];

    // Normalisation de la recherche
    $recherche = mb_strtolower(trim($recherche));
    $categorie = mb_strtolower(trim($categorie));

    foreach ($activites as $activite) {

        // Vérification des disponibilités
        if (
            ($activite['statut'] ?? '') !== 'ouverte' ||
            strtotime($activite['date_activite']) <= time() ||
            (int)$activite['participants'] >= (int)$activite['places_max']
        ) {
            continue;
        }

        // Récupération des informations
        $nom = mb_strtolower($activite['nom'] ?? '');
        $ville = mb_strtolower($activite['ville'] ?? '');
        $cat = mb_strtolower($activite['categorie'] ?? '');

        // Recherche par nom, ville ou catégorie
        $correspondance =
            $recherche === '' ||
            str_contains($nom, $recherche) ||
            str_contains($ville, $recherche) ||
            str_contains($cat, $recherche);

        // Filtrage par catégorie
        $correspondanceCategorie =
            $categorie === '' ||
            $categorie === 'toutes' ||
            $cat === $categorie;

        if ($correspondance && $correspondanceCategorie) {

            $activite['places_disponibles'] =
                (int)$activite['places_max'] -
                (int)$activite['participants'];

            $resultats[] = $activite;
        }
    }

    // Trier les activités par date
    usort($resultats, function ($a, $b) {
        return strtotime($a['date_activite'])
            <=> strtotime($b['date_activite']);
    });

    return $resultats;
}

?>
