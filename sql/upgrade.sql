-- Mise à jour additive pour une base joinly_simple déjà installée.
-- N'efface aucune donnée existante.

USE joinly_simple;

SET @existe_statut := (
	SELECT COUNT(*) FROM information_schema.COLUMNS
	WHERE TABLE_SCHEMA = 'joinly_simple'
		AND TABLE_NAME = 'utilisateur'
		AND COLUMN_NAME = 'statut'
);
SET @sql_statut := IF(@existe_statut = 0,
	'ALTER TABLE utilisateur ADD COLUMN statut VARCHAR(20) NOT NULL DEFAULT ''actif'' AFTER type_profil',
	'SELECT 1');
PREPARE stmt_statut FROM @sql_statut;
EXECUTE stmt_statut;
DEALLOCATE PREPARE stmt_statut;

CREATE TABLE IF NOT EXISTS faq (
	id INT AUTO_INCREMENT PRIMARY KEY,
	question VARCHAR(200) NOT NULL,
	reponse TEXT NOT NULL,
	ordre INT NOT NULL,
	publie TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS page_legale (
	type_page VARCHAR(30) PRIMARY KEY,
	contenu TEXT NOT NULL,
	date_maj DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS message_contact (
	id INT AUTO_INCREMENT PRIMARY KEY,
	nom VARCHAR(100) NOT NULL,
	email VARCHAR(150) NOT NULL,
	message TEXT NOT NULL,
	date_envoi DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO faq (question, reponse, ordre, publie)
SELECT seed.question, seed.reponse, seed.ordre, seed.publie
FROM (
	SELECT 'Comment m''inscrire à une activité ?' AS question, 'Créez un compte, connectez-vous, ouvrez la fiche de l''activité, puis cliquez sur « Rejoindre cette activité ». Cela n''est possible que s''il reste des places.' AS reponse, 1 AS ordre, 1 AS publie
	UNION ALL
	SELECT 'Puis-je annuler mon inscription ?' AS question, 'Oui, depuis la fiche de l''activité ou depuis la page « Mon compte ». La place redevient disponible.' AS reponse, 2 AS ordre, 1 AS publie
	UNION ALL
	SELECT 'Comment publier une activité ?' AS question, 'Lors de l''inscription, choisissez le rôle « Organisateur ». Vous accédez alors à l''espace organisateur pour créer une activité, la modifier et suivre la liste des inscrits.' AS reponse, 3 AS ordre, 1 AS publie
	UNION ALL
	SELECT 'Y a-t-il un paiement en ligne ?' AS question, 'Non. Cette version simplifiée ne gère pas les paiements. Les activités sont gratuites et l''inscription se fait directement sur le site.' AS reponse, 4 AS ordre, 1 AS publie
	UNION ALL
	SELECT 'Comment modifier mon profil ?' AS question, 'Connectez-vous puis ouvrez la page « Mon compte ». Vous pouvez y modifier votre nom, votre adresse e-mail, votre type de profil et, si besoin, votre mot de passe.' AS reponse, 5 AS ordre, 1 AS publie
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM faq);

INSERT INTO page_legale (type_page, contenu, date_maj)
SELECT 'cgu', 'Les présentes conditions générales d''utilisation s''appliquent au site JoinLy, version simplifiée réalisée dans le cadre du cours APP Info de l''ISEP.

Le site permet de consulter des activités, de créer un compte (particulier, association ou entreprise), de s''inscrire à une activité et, pour un organisateur, de publier une activité.

Les activités proposées ici sont gratuites. Ce site de démonstration n''effectue aucun paiement en ligne et n''a pas de valeur commerciale.

Chaque utilisateur est responsable des informations qu''il communique. L''administrateur peut modifier les droits d''accès, suspendre un compte, et mettre à jour la FAQ ainsi que les pages légales.

Pour toute question, utilisez le formulaire de contact du site.', NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM page_legale WHERE type_page = 'cgu');

INSERT INTO page_legale (type_page, contenu, date_maj)
SELECT 'mentions', 'Éditeur : projet étudiant JoinLy, groupe G1D Lab, ISEP (École d''ingénieurs du numérique).

Le site est un travail de cours (APP Informatique). Il est destiné à la démonstration pédagogique et n''est pas un service ouvert au public au sens commercial.

Hébergement : serveur utilisé pour le projet de cours.

Pour nous écrire, utilisez la page Contact.

Les données enregistrées (compte, inscriptions, messages de contact) servent uniquement au fonctionnement de cette démonstration.', NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM page_legale WHERE type_page = 'mentions');
