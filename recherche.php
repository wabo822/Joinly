<?php
/*
  ============================================================
   JOINLY : liste des activités avec recherche par mot-clé
   PHP procédural + mysqli + requêtes préparées
  ============================================================

  Principe :
    1. L'utilisateur tape un mot (ex. "yoga" ou "Paris") et valide le formulaire.
    2. La page se recharge avec le mot dans l'adresse : activites.php?q=yoga
    3. PHP demande à MySQL : "quelles activités ont ce mot dans le titre,
       la description ou la ville ?"
    4. PHP affiche les activités trouvées (ou toutes si la case est vide).

  ⚠ À ADAPTER : j'ai supposé une table `activites` avec les colonnes
    id, titre, description, ville, date_activite.
    Ouvre sql/schema.sql dans ton projet et remplace ces noms par les vrais.
*/


/* ------------------------------------------------------------
   ÉTAPE 1 : connexion à la base de données
   ------------------------------------------------------------
   Ton projet a déjà un fichier config.php qui fait ça. S'il crée
   déjà une connexion, remplace tout ce bloc par :
        require "config.php";
   et utilise le nom de variable de ton config.php à la place de $connexion.
*/
$connexion = mysqli_connect("localhost", "root", "", "joinly_simple");

if (!$connexion) {
    die("Connexion à la base de données impossible.");
}

// On indique que les textes sont en UTF-8 (pour les accents : é, è, à...)
mysqli_set_charset($connexion, "utf8mb4");


/* ------------------------------------------------------------
   ÉTAPE 2 : lire le mot tapé par l'utilisateur
   ------------------------------------------------------------
   $_GET["q"] contient ce qu'il y a après "?q=" dans l'adresse.
   "?? ''" = "si rien n'a été envoyé, prends un texte vide".
   trim() enlève les espaces au début et à la fin.
*/
$recherche = trim($_GET["q"] ?? "");


/* ------------------------------------------------------------
   ÉTAPE 3 : préparer la requête SQL
   ------------------------------------------------------------
   Deux cas :
     - la case est vide  → on affiche toutes les activités
     - un mot est tapé   → on affiche seulement celles qui le contiennent
*/
if ($recherche === "") {

    // Pas de mot : on prend tout, classé par date (les plus proches d'abord)
    $sql = "SELECT id, titre, description, ville, date_activite
            FROM activites
            ORDER BY date_activite ASC";
    $requete = mysqli_prepare($connexion, $sql);

} else {

    // LIKE '%yoga%' veut dire "contient yoga quelque part".
    // Le signe % remplace "n'importe quel texte".
    $motif = "%" . $recherche . "%";

    // Les "?" sont des trous qu'on remplit juste après.
    // On ne colle JAMAIS le texte de l'utilisateur directement dans la requête :
    // un pirate pourrait y glisser du SQL (injection SQL). Avec les "?",
    // MySQL traite toujours le contenu comme du simple texte.
    $sql = "SELECT id, titre, description, ville, date_activite
            FROM activites
            WHERE titre LIKE ? OR description LIKE ? OR ville LIKE ?
            ORDER BY date_activite ASC";
    $requete = mysqli_prepare($connexion, $sql);

    // On remplit les 3 "?" avec le motif.
    // "sss" veut dire : les 3 valeurs sont des textes (s = string).
    mysqli_stmt_bind_param($requete, "sss", $motif, $motif, $motif);
}


/* ------------------------------------------------------------
   ÉTAPE 4 : exécuter la requête et récupérer les résultats
   ------------------------------------------------------------ */
mysqli_stmt_execute($requete);

// On récupère le "paquet" de résultats...
$paquet = mysqli_stmt_get_result($requete);

// ...et on le transforme en liste PHP : chaque élément = une activité.
$activites = mysqli_fetch_all($paquet, MYSQLI_ASSOC);


/* ------------------------------------------------------------
   Petite fonction pour afficher du texte en toute sécurité
   ------------------------------------------------------------
   Si un texte contenait du code HTML ou JavaScript malveillant,
   htmlspecialchars() le rend inoffensif (il l'affiche comme du texte).
   On l'utilise pour TOUT texte venant de la base ou de l'utilisateur.
*/
function securiser($texte) {
    return htmlspecialchars($texte, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Activités - JoinLy</title>
</head>
<body>

    <h1>Les activités</h1>

    <!--
      ÉTAPE 5 : le formulaire de recherche
      method="get" → le mot est ajouté dans l'adresse (?q=...)
      name="q"     → le nom que PHP lit avec $_GET["q"]
      value="..."  → on remet le mot dans la case après la recherche
    -->
    <form method="get" action="activites.php">
        <input type="text" name="q" value="<?= securiser($recherche) ?>"
               placeholder="Titre, description ou ville...">
        <button type="submit">Rechercher</button>
    </form>

    <?php
    /* --------------------------------------------------------
       ÉTAPE 6 : afficher le nombre de résultats
       -------------------------------------------------------- */
    if ($recherche !== "") {
        echo "<p>" . count($activites) . " résultat(s) pour « " . securiser($recherche) . " »</p>";
    }

    // Aucun résultat : on prévient l'utilisateur
    if (count($activites) === 0) {
        echo "<p>Aucune activité trouvée.</p>";
    }

    /* --------------------------------------------------------
       ÉTAPE 7 : afficher chaque activité
       --------------------------------------------------------
       foreach répète le bloc pour CHAQUE activité de la liste.
       À chaque tour, $activite contient une activité.
    */
    foreach ($activites as $activite) {
        echo "<div>";
        echo "<h3><a href='activite.php?id=" . (int)$activite["id"] . "'>"
             . securiser($activite["titre"]) . "</a></h3>";
        echo "<p>" . securiser($activite["ville"]) . " – " . securiser($activite["date_activite"]) . "</p>";
        // mb_substr() garde seulement les 120 premiers caractères de la description
        echo "<p>" . securiser(mb_substr($activite["description"], 0, 120)) . "...</p>";
        echo "</div>";
    }
    ?>

</body>
</html>
