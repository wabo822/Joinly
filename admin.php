<?php
require "admin_commun.php";
ouvrir_administration("Administration");

$rubriques = [
	["admin_utilisateurs.php", "Utilisateurs", "Gérer les rôles et les accès.",
		"M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75"],
	["admin_activites.php", "Activités", "Consulter les inscriptions et modifier les activités.",
		"M5 5h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2V7q0-2 2-2 M7 3v4 M17 3v4 M3 10h18 M8 15h2 M14 15h2"],
	["admin_faq.php", "FAQ", "Ajouter ou modifier les questions fréquentes.",
		"M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0 M9 9a3 3 0 1 1 4.5 2.6Q12 12.5 12 14 M12 17v.1"],
	["admin_pages.php", "Pages légales", "Publier les CGU et les mentions légales.",
		"M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h6"],
	["admin_messages.php", "Messages", "Lire les messages reçus via le formulaire de contact.",
		"M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2 M2 6l10 7L22 6"],
	["forum.php", "Forum", "Modérer les sujets et les réponses.",
		"M5 3h14a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-6 4V5a2 2 0 0 1 2-2 M8 9h8 M8 13h5"],
];
?>
<p class="lien-statistiques"><a class="bouton bouton-secondaire" href="dashboard.php">Tableau de bord <span aria-hidden="true">→</span></a></p>
<nav class="rubriques-admin" aria-label="Rubriques de l’administration">
	<?php foreach ($rubriques as [$lien, $titre, $description, $icone]) { ?>
		<a href="<?= echapper($lien) ?>">
			<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor"
				stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<path d="<?= echapper($icone) ?>"/>
			</svg>
			<strong><?= echapper($titre) ?></strong>
			<span><?= echapper($description) ?></span>
		</a>
	<?php } ?>
</nav>
<?php
$conn->close();
ecrire_pied();
