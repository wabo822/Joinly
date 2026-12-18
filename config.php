<?php
// Connexion MySQL pour XAMPP (localhost, utilisateur root, mot de passe vide).
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "joinly_simple";

// Nginx indique le fichier de connexion utilisé sur le serveur.
$database_config = getenv("JOINLY_DATABASE_CONFIG");
if ($database_config !== false && $database_config !== "") {
	require $database_config;
}

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
	die("Erreur de connexion à la base de données : " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


// session_start et $_SESSION servent à garder l'utilisateur connecté.
session_start();

// Tant que les centres d'intérêt ne sont pas choisis, seules ces pages restent ouvertes.
function page_sans_choix_interets() {
	$script = "";
	if (isset($_SERVER["SCRIPT_FILENAME"]) && is_string($_SERVER["SCRIPT_FILENAME"])) {
		$script = basename($_SERVER["SCRIPT_FILENAME"]);
	}
	if ($script == "interets.php" || $script == "deconnexion.php" || $script == "verifier_email.php") {
		return true;
	}
	return false;
}

// Protège le texte affiché dans la page HTML.
function echapper($texte) {
	return htmlspecialchars($texte, ENT_QUOTES, "UTF-8");
}

function champ_csrf() {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    echo '<input type="hidden" name="csrf" value="' . echapper($_SESSION['csrf']) . '">';
}

function csrf_valide() {
    return isset($_SESSION['csrf']) && is_string($_POST['csrf'] ?? null)
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// Si le compte a été suspendu, on le déconnecte.
if (isset($_SESSION["utilisateur_id"])) {
	$id_session = $_SESSION["utilisateur_id"] + 0;
	$req = $conn->prepare("SELECT nom, role, type_profil, statut, interets_choisis_le FROM utilisateur WHERE id = ?");
	if ($req) {
		$req->bind_param("i", $id_session);
		$req->execute();
		$compte = $req->get_result()->fetch_assoc();
		$req->close();
		if ($compte && $compte["statut"] == "actif") {
			$_SESSION["nom"] = $compte["nom"];
			$_SESSION["role"] = $compte["role"];
			$_SESSION["type_profil"] = $compte["type_profil"];
			if ($compte["interets_choisis_le"] === null && !page_sans_choix_interets()) {
				$conn->close();
				header("Location: interets.php");
				exit;
			}
		} else {
			$_SESSION = [];
			session_regenerate_id(true);
		}
	}
}

function est_connecte() {
	return isset($_SESSION["utilisateur_id"]);
}

function est_association() {
	return est_connecte() && ($_SESSION["type_profil"] ?? "") === "association";
}

function est_organisateur() {
	return est_connecte() && ($_SESSION["role"] == "organisateur" || $_SESSION["role"] == "admin");
}

function est_admin() {
	return est_connecte() && $_SESSION["role"] == "admin";
}

function peut_gerer_activite($activite) {
	if (!$activite || !est_connecte()) {
		return false;
	}
	if (($activite["organisateur_id"] + 0) == ($_SESSION["utilisateur_id"] + 0) || est_admin()) {
		return true;
	}
	return false;
}

// Message de succès ou d'erreur, avec un lien de retour facultatif.
function ecrire_message($type, $texte, $url = "", $libelle = "") {
	if ($type == "ok") {
		$classe = "message message-ok";
	} else {
		$classe = "message message-erreur";
	}
	echo "<p class=\"" . $classe . "\">" . echapper($texte) . "</p>\n";
	if ($url != "") {
		echo "<p><a class=\"bouton bouton-secondaire\" href=\"" . echapper($url) . "\">" . echapper($libelle) . "</a></p>\n";
	}
}

// Champ de formulaire habituel (texte, email, password, date, time, number, textarea).
function ecrire_champ($type, $nom, $libelle, $valeur = "", $requis = true) {
	echo "<div class=\"champ\">\n";
	echo "<label for=\"" . echapper($nom) . "\">" . echapper($libelle) . "</label>\n";
	$req = "";
	if ($requis) {
		$req = " required";
	}
	if ($type == "textarea") {
		echo "<textarea id=\"" . echapper($nom) . "\" name=\"" . echapper($nom) . "\"" . $req . ">" . echapper($valeur) . "</textarea>\n";
	} else {
		$extra = "";
		if ($type == "number") {
			$extra = " min=\"1\"";
		}
		echo "<input type=\"" . echapper($type) . "\" id=\"" . echapper($nom) . "\" name=\"" . echapper($nom) . "\"" . $req . $extra . " value=\"" . echapper($valeur) . "\">\n";
	}
	echo "</div>\n";
}

require_once __DIR__ . "/photos_activites.php";

function ecrire_carte_activite($ligne, $balise_titre) {
	echo "<article class=\"carte\">\n";
	ecrire_photo_activite($ligne);
	echo "<div class=\"carte-texte\">\n";
	echo "<span class=\"badge\">" . echapper($ligne["categorie_nom"]) . "</span>\n";
	echo "<" . $balise_titre . ">" . echapper($ligne["titre"]) . "</" . $balise_titre . ">\n";
	echo "<p>" . echapper($ligne["ville"]) . " — " . echapper($ligne["date_debut"]) . " à " . echapper($ligne["heure_debut"]) . "</p>\n";
	echo "<p>Organisé par " . echapper($ligne["organisateur_nom"]) . "</p>\n";
	echo "<p class=\"places\">Places restantes : " . echapper($ligne["places_restantes"]) . " / " . echapper($ligne["nb_places"]) . "</p>\n";
	echo "<p class=\"actions\"><a class=\"bouton\" href=\"activite.php?id=" . echapper($ligne["id"]) . "\">Voir la fiche</a></p>\n";
	echo "</div>\n";
	echo "</article>\n";
}

function ecrire_page_legale($conn, $type_page, $titre) {
	echo "<h1>" . echapper($titre) . "</h1>\n";
	$page = null;
	if ($type_page == "cgu" || $type_page == "mentions") {
		$stmt = $conn->prepare("SELECT contenu, date_maj FROM page_legale WHERE type_page = ?");
		if ($stmt) {
			$stmt->bind_param("s", $type_page);
			$stmt->execute();
			$page = $stmt->get_result()->fetch_assoc();
			$stmt->close();
		}
	}
	if ($page) {
		echo "<section class=\"fiche page-legale\">\n";
		echo "<p>" . nl2br(echapper($page["contenu"])) . "</p>\n";
		echo "<p>Dernière mise à jour : " . echapper($page["date_maj"]) . "</p>\n";
		echo "</section>\n";
	} else {
		echo "<p>Le contenu n'est pas encore disponible.</p>\n";
	}
}

function ecrire_debut_tableau($titres) {
	echo "<table>\n<tr>";
	$i = 0;
	while ($i < count($titres)) {
		echo "<th>" . echapper($titres[$i]) . "</th>";
		$i = $i + 1;
	}
	echo "</tr>\n";
}

function ecrire_entete($titre_page) {
	echo "<!DOCTYPE html>\n";
	echo "<html lang=\"fr\">\n";
	echo "<head>\n";
	echo "<meta charset=\"UTF-8\">\n";
	echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n";
	echo "<title>" . echapper($titre_page) . " — JoinLy</title>\n";
	$version_css = substr(hash_file("sha256", __DIR__ . "/css/style.css"), 0, 12);
	echo "<link rel=\"stylesheet\" href=\"css/style.css?v=" . $version_css . "\">\n";
	echo "<link rel=\"icon\" type=\"image/svg+xml\" href=\"img/favicon.svg\">\n";
	echo "</head>\n";
	echo "<body>\n";
	echo "<header class=\"entete\">\n";
	echo "<div class=\"entete-contenu\">\n";
	echo "<a class=\"logo\" href=\"index.php\">";
	echo "<img src=\"img/logo.png\" alt=\"JoinLy\" width=\"140\" height=\"40\">";
	echo "</a>\n";
	echo "<nav>\n";
	echo "<ul>\n";
	echo "<li><a href=\"index.php\">Accueil</a></li>\n";
	echo "<li><a href=\"activites.php\">Activités</a></li>\n";
	echo "<li><a href=\"forum.php\">Forum</a></li>\n";
	echo "<li><a href=\"faq.php\">FAQ</a></li>\n";
	echo "<li><a href=\"contact.php\">Contact</a></li>\n";
	if (est_connecte()) {
		echo "<li><a href=\"compte.php\">Mon compte</a></li>\n";
		if (est_organisateur()) {
			echo "<li><a href=\"organisateur.php\">Espace organisateur</a></li>\n";
		}
		if (est_admin()) {
			echo "<li><a href=\"admin.php\">Administration</a></li>\n";
		}
		echo "<li>";
		echo "<form action=\"deconnexion.php\" method=\"post\" class=\"form-deconnexion\">";
		echo "<input type=\"submit\" value=\"Déconnexion\">";
		echo "</form>";
		echo "</li>\n";
	} else {
		echo "<li><a href=\"connexion.php\">Connexion</a></li>\n";
		echo "<li><a class=\"lien-inscription\" href=\"inscription.php\">Inscription</a></li>\n";
	}
	echo "</ul>\n";
	echo "</nav>\n";
	echo "</div>\n";
	echo "</header>\n";
	echo "<main class=\"contenu\">\n";
}

function ecrire_pied() {
	echo "</main>\n";
	echo "<footer class=\"pied\">\n";
	echo "<nav>\n";
	echo "<ul>\n";
	echo "<li><a href=\"faq.php\">FAQ</a></li>\n";
	echo "<li><a href=\"contact.php\">Contact</a></li>\n";
	echo "<li><a href=\"cgu.php\">CGU</a></li>\n";
	echo "<li><a href=\"mentions.php\">Mentions légales</a></li>\n";
	echo "</ul>\n";
	echo "</nav>\n";
	
	echo "</footer>\n";
	echo "</body>\n";
	echo "</html>\n";
}
