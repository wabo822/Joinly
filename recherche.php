<?php
$connexion = mysqli_connect("localhost", "root", "", "joinly_simple");

if (!$connexion) {
    die("Connexion à la base de données impossible.");
}

mysqli_set_charset($connexion, "utf8mb4");

$recherche = trim($_GET["q"] ?? "");

if ($recherche === "") {
    $sql = "SELECT id, titre, description, Lieu , date_activite, Heure_debut, Heure_fin
            FROM activites
            ORDER BY date_activite ASC";
    $requete = mysqli_prepare($connexion, $sql);
} else {
    $motif = "%" . $recherche . "%";

    $sql = "SELECT ID, Nom, Description, Lieu, date_activite
            FROM activites
            WHERE titre LIKE ? OR description LIKE ? OR ville LIKE ?
            ORDER BY date_activite ASC";
    $requete = mysqli_prepare($connexion, $sql);
    mysqli_stmt_bind_param($requete, "sss", $motif, $motif, $motif);
}

mysqli_stmt_execute($requete);
$paquet = mysqli_stmt_get_result($requete);
$activites = mysqli_fetch_all($paquet, MYSQLI_ASSOC);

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

    <form method="get" action="activites.php">
        <input type="text" name="q" value="<?= securiser($recherche) ?>"
               placeholder="Titre, description ou ville...">
        <button type="submit">Rechercher</button>
    </form>

    <?php
    if ($recherche !== "") {
        echo "<p>" . count($activites) . " résultat(s) pour « " . securiser($recherche) . " »</p>";
    }

    if (count($activites) === 0) {
        echo "<p>Aucune activité trouvée.</p>";
    }

    foreach ($activites as $activite) {
        echo "<div>";
        echo "<h3><a href='activite.php?id=" . (int)$activite["id"] . "'>"
             . securiser($activite["titre"]) . "</a></h3>";
        echo "<p>" . securiser($activite["ville"]) . " – " . securiser($activite["date_activite"]) . "</p>";
        echo "<p>" . securiser(mb_substr($activite["description"], 0, 120)) . "...</p>";
        echo "</div>";
    }
    ?>

</body>
</html>
