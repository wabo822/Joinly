<?php
require "config.php";

// Un sujet reste lisible par tous. Seuls les comptes connectés peuvent écrire.
function texte_forum($champ) {
	return is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : "";
}

function publier_forum($conn, $sujet_id, $nouveau, $titre, $contenu) {
	if (!est_connecte() || !csrf_valide()) {
		http_response_code(403);
		throw new DomainException("Reconnectez-vous ou rechargez le formulaire.");
	}
	$action = $_POST["action"] ?? "";
	$auteur = $_SESSION["utilisateur_id"];
	if (($nouveau && $action === "creer") || ($sujet_id && $action === "repondre")) {
		if (!preg_match('/\A.{1,3000}\z/us', $contenu)) {
			throw new DomainException("Votre message doit contenir entre 1 et 3 000 caractères.");
		}
		if ($nouveau) {
			if (!preg_match('/\A.{1,150}\z/u', $titre)) {
				throw new DomainException("Le titre doit contenir entre 1 et 150 caractères.");
			}
			$conn->execute_query("INSERT INTO forum_sujet (auteur_id, titre, contenu) VALUES (?, ?, ?)", [$auteur, $titre, $contenu]);
			return "forum.php?sujet=" . $conn->insert_id;
		}
		$conn->execute_query("INSERT INTO forum_reponse (sujet_id, auteur_id, contenu) VALUES (?, ?, ?)", [$sujet_id, $auteur, $contenu]);
		return "forum.php?sujet=$sujet_id#reponse-" . $conn->insert_id;
	}
	if (!$sujet_id || !est_admin()) {
		http_response_code(403);
		throw new DomainException("Action non autorisée.");
	}
	if ($action === "supprimer_sujet") {
		// Les réponses sont supprimées par la clé étrangère.
		$conn->execute_query("DELETE FROM forum_sujet WHERE id = ?", [$sujet_id]);
		return "forum.php";
	}
	$reponse_id = filter_var($_POST["reponse_id"] ?? null, FILTER_VALIDATE_INT);
	if ($action === "supprimer_reponse" && $reponse_id > 0) {
		$conn->execute_query("DELETE FROM forum_reponse WHERE id = ? AND sujet_id = ?", [$reponse_id, $sujet_id]);
		if ($conn->affected_rows === 1) {
			return "forum.php?sujet=$sujet_id";
		}
	}
	throw new DomainException("Cette action n’est plus disponible.");
}

function moderation_forum($reponse_id = null) {
	if (!est_admin()) {
		return;
	}
	?>
	<details class="moderation">
		<summary><?= $reponse_id ? "Supprimer cette réponse" : "Supprimer ce sujet" ?></summary>
		<form method="post">
			<?php champ_csrf(); ?>
			<?php if ($reponse_id) { ?>
				<input type="hidden" name="reponse_id" value="<?= (int) $reponse_id ?>">
				<p>Supprimer définitivement cette réponse ?</p>
			<?php } else { ?>
				<p>Supprimer définitivement ce sujet et toutes ses réponses ?</p>
			<?php } ?>
			<button class="bouton bouton-danger" name="action" value="<?= $reponse_id ? 'supprimer_reponse' : 'supprimer_sujet' ?>">Confirmer la suppression</button>
		</form>
	</details>
	<?php
}

function message_forum($message, $reponse = false) {
	?>
	<article class="publication" <?= $reponse ? 'id="reponse-' . (int) $message["id"] . '"' : '' ?>>
		<div class="auteur-forum">
			<strong><?= echapper($message["nom"]) ?></strong>
			<time datetime="<?= str_replace(" ", "T", $message["cree_le"]) ?>"><?= date("d/m/Y à H:i", strtotime($message["cree_le"])) ?></time>
		</div>
		<p><?= nl2br(echapper($message["contenu"])) ?></p>
		<?php moderation_forum($reponse ? $message["id"] : null); ?>
	</article>
	<?php
}

$nouveau = isset($_GET["nouveau"]) && !isset($_GET["sujet"]);
$sujet = null;
$sujet_id = filter_var($_GET["sujet"] ?? null, FILTER_VALIDATE_INT);
if ($sujet_id > 0) {
	$sujet = $conn->execute_query("SELECT s.id, s.titre, s.contenu, s.cree_le, u.nom
		FROM forum_sujet s JOIN utilisateur u ON u.id = s.auteur_id WHERE s.id = ?", [$sujet_id])->fetch_assoc();
}
$erreur = "";
$titre = texte_forum("titre");
$contenu = texte_forum("contenu");
if (isset($_GET["sujet"]) && !$sujet) {
	http_response_code(404);
	$erreur = "Ce sujet est introuvable ou a été supprimé.";
} else if ($_SERVER["REQUEST_METHOD"] === "POST") {
	try {
		$lien = publier_forum($conn, $sujet_id, $nouveau, $titre, $contenu);
		header("Location: " . $lien, true, 303);
		exit;
	} catch (DomainException $e) {
		$erreur = $e->getMessage();
	} catch (mysqli_sql_exception $e) {
		$erreur = "Impossible d’enregistrer votre demande. Rechargez la page et réessayez.";
	}
}
ecrire_entete($sujet["titre"] ?? "Forum");
?>
<div class="forum">
<?php if ($nouveau || isset($_GET["sujet"])) { ?>
	<a href="forum.php">← Tous les sujets</a>
<?php } else if (est_admin()) { ?>
	<a href="admin.php">← Administration</a>
<?php }
if ($erreur !== "") {
	ecrire_message("erreur", $erreur);
}
if ($sujet || $nouveau) {
	if ($sujet) {
		echo "<h1>" . echapper($sujet["titre"]) . "</h1>";
		message_forum($sujet);
		$reponses = $conn->execute_query("SELECT r.id, r.contenu, r.cree_le, u.nom
			FROM forum_reponse r JOIN utilisateur u ON u.id = r.auteur_id
			WHERE r.sujet_id = ? ORDER BY r.cree_le, r.id", [$sujet_id]);
		$n = $reponses->num_rows;
		echo "<h2>" . ($n === 0 ? "Aucune réponse pour le moment" : ($n === 1 ? "1 réponse" : "$n réponses")) . "</h2>";
		while ($reponse = $reponses->fetch_assoc()) {
			message_forum($reponse, true);
		}
	} else {
		echo "<h1>Nouveau sujet</h1>";
	}
	if (est_connecte()) { ?>
		<form method="post" class="publication redaction">
			<?php champ_csrf(); ?>
			<?php if ($nouveau) { ?>
				<label for="titre">Titre du sujet</label>
				<input id="titre" name="titre" type="text" maxlength="150" value="<?= echapper($titre) ?>" required>
			<?php } ?>
			<label for="contenu"><?= $nouveau ? "Votre message" : "Votre réponse" ?></label>
			<textarea id="contenu" name="contenu" maxlength="3000" required aria-describedby="aide-forum"><?= echapper($contenu) ?></textarea>
			<small id="aide-forum">Votre nom et votre message seront publics. Évitez les coordonnées personnelles.</small>
			<button class="bouton" name="action" value="<?= $nouveau ? 'creer' : 'repondre' ?>"><?= $nouveau ? "Publier le sujet" : "Publier ma réponse" ?></button>
		</form>
	<?php } else { ?>
		<p><a href="connexion.php">Connectez-vous</a> pour <?= $nouveau ? "créer un sujet" : "répondre" ?>.</p>
	<?php }
} else if (!isset($_GET["sujet"])) {
	$sujets = $conn->query("SELECT s.id, s.titre, u.nom, COUNT(r.id) AS nb,
		COALESCE(MAX(r.cree_le), s.cree_le) AS derniere_activite
		FROM forum_sujet s JOIN utilisateur u ON s.auteur_id = u.id
		LEFT JOIN forum_reponse r ON r.sujet_id = s.id
		GROUP BY s.id, s.titre, u.nom, s.cree_le ORDER BY derniere_activite DESC, s.id DESC");
	?>
	<div class="entete-forum">
		<div>
			<h1>Forum</h1>
			<p>Posez vos questions et préparez vos sorties avec les autres membres.</p>
		</div>
		<?php if (est_connecte()) { ?>
			<a href="forum.php?nouveau=1" class="bouton">+ Nouveau sujet</a>
		<?php } else { ?>
			<a href="connexion.php" class="bouton">Se connecter pour participer</a>
		<?php } ?>
	</div>
	<?php if ($sujets->num_rows === 0) { ?>
		<div class="publication">
			<h2>Aucun sujet pour le moment</h2>
			<p>Besoin d’un conseil pour une première randonnée ? Lancez la discussion.</p>
		</div>
	<?php } else { ?>
		<h2>Discussions récentes</h2>
		<ul class="liste-sujets">
		<?php while ($ligne = $sujets->fetch_assoc()) { ?>
			<li>
				<a href="forum.php?sujet=<?= (int) $ligne['id'] ?>">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
						<path d="M5 3h14a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-6 4V5a2 2 0 0 1 2-2 M8 9h8 M8 13h5"/>
					</svg>
					<span>
						<strong><?= echapper($ligne["titre"]) ?></strong>
						<small>Par <?= echapper($ligne["nom"]) ?> · Dernière activité le <?= date("d/m/Y à H:i", strtotime($ligne["derniere_activite"])) ?></small>
					</span>
					<span class="nb-reponses"><?= (int) $ligne["nb"] ?> réponse<?= $ligne["nb"] > 1 ? "s" : "" ?></span>
				</a>
			</li>
		<?php } ?>
		</ul>
	<?php }
} ?>
</div>
<?php
$conn->close();
ecrire_pied();
