-- Base de données JoinLy (version simplifiée, cours APP Info)
-- Encodage utf8mb4, moteur InnoDB (contraintes et transactions)

CREATE DATABASE IF NOT EXISTS joinly_simple
	CHARACTER SET utf8mb4
	COLLATE utf8mb4_general_ci;

USE joinly_simple;

CREATE TABLE utilisateur (
	id INT AUTO_INCREMENT PRIMARY KEY,
	nom VARCHAR(100) NOT NULL,
	email VARCHAR(150) NOT NULL,
	mot_de_passe VARCHAR(100) NOT NULL,
	role VARCHAR(20) NOT NULL,
	type_profil VARCHAR(20) NOT NULL,
	statut VARCHAR(20) NOT NULL,
	date_inscription DATETIME NOT NULL,
	email_verifie_le DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
	interets_choisis_le DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
	CONSTRAINT uq_utilisateur_email UNIQUE (email),
	CONSTRAINT ck_utilisateur_role CHECK (role IN ('membre', 'organisateur', 'admin')),
	CONSTRAINT ck_utilisateur_type CHECK (type_profil IN ('particulier', 'association', 'entreprise')),
	CONSTRAINT ck_utilisateur_statut CHECK (statut IN ('actif', 'suspendu'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS verification_email (
    utilisateur_id INT PRIMARY KEY,
    destination VARCHAR(150) NOT NULL,
    empreinte CHAR(64) NOT NULL,
    envoye_le DATETIME NOT NULL,
    expire_le DATETIME NOT NULL,
    essais TINYINT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quota_email (
    source CHAR(64) PRIMARY KEY,
    debut DATETIME NOT NULL,
    nombre INT UNSIGNED NOT NULL,
    INDEX (debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categorie (
	id INT AUTO_INCREMENT PRIMARY KEY,
	nom VARCHAR(50) NOT NULL,
	CONSTRAINT uq_categorie_nom UNIQUE (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Centres d'intérêt choisis par un utilisateur, parmi les catégories d'activités.
-- interets_choisis_le NULL : le compte n'a pas encore passé l'étape (inscription nouvelle).
CREATE TABLE interet (
	utilisateur_id INT NOT NULL,
	categorie_id INT NOT NULL,
	PRIMARY KEY (utilisateur_id, categorie_id),
	CONSTRAINT fk_interet_utilisateur
		FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id)
		ON UPDATE CASCADE
		ON DELETE CASCADE,
	CONSTRAINT fk_interet_categorie
		FOREIGN KEY (categorie_id) REFERENCES categorie(id)
		ON UPDATE CASCADE
		ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE activite (
	id INT AUTO_INCREMENT PRIMARY KEY,
	titre VARCHAR(150) NOT NULL,
	description TEXT NOT NULL,
	lieu VARCHAR(150) NOT NULL,
	ville VARCHAR(100) NOT NULL,
	date_debut DATE NOT NULL,
	heure_debut TIME NOT NULL,
	nb_places INT NOT NULL,
	categorie_id INT NOT NULL,
	organisateur_id INT NOT NULL,
	date_creation DATETIME NOT NULL,
	CONSTRAINT ck_activite_places CHECK (nb_places >= 1),
	CONSTRAINT fk_activite_categorie
		FOREIGN KEY (categorie_id) REFERENCES categorie(id)
		ON UPDATE CASCADE
		ON DELETE RESTRICT,
	CONSTRAINT fk_activite_organisateur
		FOREIGN KEY (organisateur_id) REFERENCES utilisateur(id)
		ON UPDATE CASCADE
		ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Association inscrit : un utilisateur peut rejoindre plusieurs activités
CREATE TABLE inscription (
	id INT AUTO_INCREMENT PRIMARY KEY,
	utilisateur_id INT NOT NULL,
	activite_id INT NOT NULL,
	nb_participants INT NOT NULL DEFAULT 1 CHECK (nb_participants >= 1),
	date_inscription DATETIME NOT NULL,
	CONSTRAINT uq_inscription UNIQUE (utilisateur_id, activite_id),
	CONSTRAINT fk_inscription_utilisateur
		FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id)
		ON UPDATE CASCADE
		ON DELETE CASCADE,
	CONSTRAINT fk_inscription_activite
		FOREIGN KEY (activite_id) REFERENCES activite(id)
		ON UPDATE CASCADE
		ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS forum_sujet (
	id INT AUTO_INCREMENT PRIMARY KEY,
	auteur_id INT NOT NULL,
	titre VARCHAR(150) NOT NULL,
	contenu TEXT NOT NULL,
	cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (auteur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS forum_reponse (
	id INT AUTO_INCREMENT PRIMARY KEY,
	sujet_id INT NOT NULL,
	auteur_id INT NOT NULL,
	contenu TEXT NOT NULL,
	cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX (sujet_id, cree_le, id),
	FOREIGN KEY (sujet_id) REFERENCES forum_sujet(id) ON DELETE CASCADE,
	FOREIGN KEY (auteur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE faq (
	id INT AUTO_INCREMENT PRIMARY KEY,
	question VARCHAR(200) NOT NULL,
	reponse TEXT NOT NULL,
	ordre INT NOT NULL,
	publie TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE page_legale (
	type_page VARCHAR(30) PRIMARY KEY,
	contenu TEXT NOT NULL,
	date_maj DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE message_contact (
	id INT AUTO_INCREMENT PRIMARY KEY,
	nom VARCHAR(100) NOT NULL,
	email VARCHAR(150) NOT NULL,
	message TEXT NOT NULL,
	date_envoi DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categorie (nom) VALUES
	('Sport'),
	('Culture'),
	('Restauration'),
	('Plein air'),
	('Atelier');

-- Comptes de démonstration : mot de passe commun haché avec un sel par compte.
INSERT INTO utilisateur (nom, email, mot_de_passe, role, type_profil, statut, date_inscription) VALUES
	('Alice Martin', 'alice@demo.fr', '$2y$10$040XYjCFhuqVlUjQ5ejky.USIJ4w48ll7WAgEI2Hlwr33P.PrFWEC', 'membre', 'particulier', 'actif', '2026-11-01 10:00:00'),
	('Bob Dupont', 'bob@demo.fr', '$2y$10$UKFYPxZHu6iE8.GztUfpGeBCjKcBIs7h.vlPF7yDPsi/nwWlgMPoO', 'organisateur', 'particulier', 'actif', '2026-11-02 11:00:00'),
	('Association Sportive de Lyon', 'asso@demo.fr', '$2y$10$eq/ZEWijaDLzFJXlu.VPdezQhYISJZ9jP9GA/fc3mrfuv1O2TpPmO', 'organisateur', 'association', 'actif', '2026-11-03 09:30:00'),
	('Administrateur', 'admin@demo.fr', '$2y$10$rByaB71XmrhGy2gddoz3zeXB8uTuKudr2pk5MQyLrbugyVtSi24rO', 'admin', 'particulier', 'actif', '2026-11-01 08:00:00');

INSERT INTO activite (titre, description, lieu, ville, date_debut, heure_debut, nb_places, categorie_id, organisateur_id, date_creation) VALUES
	('Yoga au parc', 'Séance de yoga en plein air, tous niveaux. Apportez votre tapis.', 'Parc des Buttes-Chaumont', 'Paris', '2026-12-06', '10:00:00', 15, 1, 2, '2026-11-10 14:00:00'),
	('Visite du musée', 'Visite commentée d''une exposition temporaire, puis échange autour d''un café.', 'Musée d''Orsay', 'Paris', '2026-12-12', '14:00:00', 20, 2, 2, '2026-11-12 16:00:00'),
	('Atelier cuisine d''hiver', 'Préparer ensemble un menu de saison. Places limitées.', 'Cuisine partagée de la Croix-Rousse', 'Lyon', '2026-12-18', '18:30:00', 8, 5, 3, '2026-11-15 10:00:00'),
	('Foot entre amis', 'Match amical de football à 5 contre 5. Ballon fourni.', 'Terrain de la Tête d''Or', 'Lyon', '2027-01-10', '15:00:00', 10, 1, 3, '2026-11-18 12:00:00'),
	('Concert acoustique', 'Soirée de chansons françaises en petit comité.', 'Café des Arts', 'Marseille', '2026-12-20', '20:00:00', 30, 2, 2, '2026-11-20 09:00:00'),
	('Randonnée en forêt', 'Boucle de 12 km, rythme tranquille, pique-nique à midi.', 'Forêt de Fontainebleau', 'Fontainebleau', '2027-01-17', '09:00:00', 12, 4, 3, '2026-11-22 18:00:00'),
	('Yoga doux en plein air', 'Activité de démonstration. Une séance de respiration et de mouvements doux, accessible aux débutants. Apportez un tapis et une tenue chaude.', 'Espace vert du centre-ville', 'Fontainebleau', '2026-12-13', '11:00:00', 14, 1, 2, '2026-12-11 09:55:52'),
	('Sortie photo dans le 11ᵉ', 'Activité de démonstration. Un parcours à pied pour travailler le cadrage et la lumière. Un téléphone ou un appareil photo suffit.', 'Quartier Oberkampf', 'Paris', '2026-12-14', '14:00:00', 12, 5, 2, '2026-12-11 09:55:52'),
	('Atelier cuisine végétarienne', 'Activité de démonstration. Préparez une soupe de saison et un plat végétarien simple, puis partagez les recettes en groupe.', 'Cuisine pédagogique', 'Lyon', '2026-12-16', '18:30:00', 10, 3, 3, '2026-12-11 09:55:52'),
	('Tournoi amical de futsal', 'Activité de démonstration. Des matchs courts en équipes mixtes. Les équipes sont formées sur place et tous les niveaux sont bienvenus.', 'Gymnase de quartier', 'Lyon', '2026-12-19', '14:30:00', 20, 1, 3, '2026-12-11 09:55:52'),
	('Visite d’une exposition de design', 'Activité de démonstration. Un parcours pour observer les affiches, le mobilier et les objets du quotidien, suivi d’un échange sur les pièces préférées.', 'Espace d’exposition du centre-ville', 'Paris', '2026-12-22', '15:00:00', 16, 2, 2, '2026-12-11 09:55:52'),
	('Soirée jeux de société coopératifs', 'Activité de démonstration. Découvrez des jeux où toute la table joue en équipe. Les règles sont expliquées au début de chaque partie.', 'Salle associative', 'Lille', '2026-12-27', '17:00:00', 18, 2, 2, '2026-12-11 09:55:52'),
	('Randonnée des rochers', 'Activité de démonstration. Une boucle d’environ 8 km sur des chemins forestiers. Prévoyez des chaussures adaptées, de l’eau et un vêtement de pluie.', 'Départ en lisière de forêt', 'Fontainebleau', '2026-12-29', '10:00:00', 16, 4, 2, '2026-12-11 09:55:52'),
	('Concert acoustique de début d’année', 'Activité de démonstration. Une rencontre autour de morceaux instrumentaux et de chansons acoustiques dans une petite salle.', 'Salle de quartier', 'Bordeaux', '2027-01-02', '18:00:00', 26, 2, 2, '2026-12-11 09:55:52'),
	('Cercle de lecture des nouvelles', 'Activité de démonstration. Chaque personne peut apporter une nouvelle courte, puis présenter un passage et échanger avec le groupe.', 'Salle de lecture', 'Paris', '2027-01-04', '18:30:00', 12, 2, 2, '2026-12-11 09:55:52'),
	('Atelier de programmation web', 'Activité de démonstration. Créez une page simple en HTML et CSS, puis partagez votre résultat. Apportez un ordinateur portable.', 'Salle informatique', 'Nantes', '2027-01-06', '18:00:00', 14, 5, 2, '2026-12-11 09:55:52'),
	('Matinée de bénévolat et de tri', 'Activité de démonstration. Aidez à trier des livres et du matériel pour une collecte. Les consignes sont données au début de la séance.', 'Local associatif', 'Marseille', '2027-01-09', '10:00:00', 15, 5, 2, '2026-12-11 09:55:52'),
	('Basket loisir en salle', 'Activité de démonstration. Un échauffement commun, quelques exercices et des petits matchs. Apportez des chaussures de salle.', 'Gymnase de quartier', 'Lyon', '2027-01-11', '19:00:00', 18, 1, 3, '2026-12-11 09:55:52'),
	('Atelier peinture et couleurs', 'Activité de démonstration. Testez les mélanges de couleurs, puis réalisez une petite composition. La séance est ouverte aux débutants.', 'Atelier de quartier', 'Lille', '2027-01-12', '17:30:00', 12, 5, 2, '2026-12-11 09:55:52'),
	('Dégustation de fromages régionaux', 'Activité de démonstration. Comparez plusieurs textures et affinages. La dégustation contient des produits laitiers.', 'Salle de dégustation', 'Dijon', '2027-01-14', '18:00:00', 12, 3, 2, '2026-12-11 09:55:52'),
	('Atelier vidéo avec un smartphone', 'Activité de démonstration. Filmez une courte séquence à deux et découvrez les bases du montage. Apportez un téléphone chargé.', 'Espace numérique de quartier', 'Nantes', '2027-01-16', '14:00:00', 12, 5, 2, '2026-12-11 09:55:52'),
	('Initiation au jardin partagé', 'Activité de démonstration. Préparez le sol pour le printemps et découvrez le compostage en petit groupe. Apportez des gants.', 'Jardin de quartier', 'Montpellier', '2027-01-20', '14:30:00', 14, 4, 2, '2026-12-11 09:55:52'),
	('Atelier théâtre d’improvisation', 'Activité de démonstration. Essayez des jeux d’écoute et de courtes scènes à plusieurs. Aucune expérience du théâtre n’est nécessaire.', 'Salle de répétition', 'Paris', '2027-01-23', '15:00:00', 16, 2, 2, '2026-12-11 09:55:52'),
	('Rencontre d’échecs pour débutants', 'Activité de démonstration. Revoyez les règles, résolvez quelques exercices, puis jouez des parties sans classement.', 'Salle associative', 'Toulouse', '2027-01-24', '14:00:00', 16, 2, 2, '2026-12-11 09:55:52'),
	('Sortie vélo le long des canaux', 'Activité de démonstration. Un parcours tranquille avec des pauses, accessible à toute personne à l’aise à vélo. Prévoyez un casque.', 'Départ près des quais', 'Strasbourg', '2027-01-30', '10:30:00', 16, 1, 2, '2026-12-11 09:55:52'),
	('Atelier pâtisserie de saison', 'Activité de démonstration. Réalisez de petits gâteaux à partager, apprenez les gestes de base et repartez avec les recettes.', 'Cuisine pédagogique', 'Lyon', '2027-02-06', '14:00:00', 10, 3, 3, '2026-12-11 09:55:52');

INSERT INTO inscription (utilisateur_id, activite_id, date_inscription) VALUES
	(1, 1, '2026-11-20 15:10:00'),
	(1, 2, '2026-11-21 09:00:00'),
	(4, 1, '2026-11-22 11:30:00'),
	(1, 5, '2026-11-25 19:00:00');

-- Exemples réservés à une installation de démonstration.
INSERT INTO forum_sujet (auteur_id, titre, contenu) VALUES
	(1, 'Randonnée à Fontainebleau : que faut-il apporter ?', 'C’est ma première sortie avec le groupe. Est-ce qu’on prévoit une pause pour déjeuner ?'),
	(2, 'Soirée jeux à Lille : quels jeux apporter ?', 'Je peux apporter deux jeux coopératifs. Qui aimerait expliquer les règles aux débutants ?');

INSERT INTO forum_reponse (sujet_id, auteur_id, contenu) VALUES
	(1, 3, 'Oui, on pique-nique à midi. Pensez à prendre votre repas, de l’eau et des chaussures de marche.');

INSERT INTO faq (question, reponse, ordre, publie) VALUES
	('Comment m''inscrire à une activité ?', 'Créez un compte, connectez-vous, ouvrez la fiche de l''activité, puis cliquez sur « Rejoindre cette activité ». Cela n''est possible que s''il reste des places.', 1, 1),
	('Puis-je annuler mon inscription ?', 'Oui, depuis la fiche de l''activité ou depuis la page « Mon compte ». Toutes les places réservées sont alors libérées.', 2, 1),
	('Comment publier une activité ?', 'Lors de l''inscription, choisissez le rôle « Organisateur ». Les associations disposent automatiquement de ce rôle. Vous accédez alors à l''espace organisateur pour créer une activité, la modifier et suivre la liste des inscrits.', 3, 1),
	('Y a-t-il un paiement en ligne ?', 'Non. Cette version simplifiée ne gère pas les paiements. Les activités sont gratuites et l''inscription se fait directement sur le site.', 4, 1),
	('Comment modifier mon profil ?', 'Connectez-vous puis ouvrez la page « Mon compte ». Vous pouvez y modifier votre nom, votre type de profil et votre mot de passe. Votre adresse e-mail et votre identifiant restent fixes.', 5, 1);

INSERT INTO page_legale (type_page, contenu, date_maj) VALUES
	('cgu', 'Les présentes conditions générales d''utilisation s''appliquent au site JoinLy, version simplifiée réalisée dans le cadre du cours APP Info de l''ISEP.

Le site permet de consulter des activités, de créer un compte (particulier, association ou entreprise), de s''inscrire à une activité et, pour un organisateur, de publier une activité.

Les activités proposées ici sont gratuites. Ce site de démonstration n''effectue aucun paiement en ligne et n''a pas de valeur commerciale.

Chaque utilisateur est responsable des informations qu''il communique. L''administrateur peut modifier les droits d''accès, suspendre un compte, et mettre à jour la FAQ ainsi que les pages légales.

Pour toute question, utilisez le formulaire de contact du site.', '2026-12-01 00:00:00'),
	('mentions', 'Éditeur : projet étudiant JoinLy, groupe G1D Lab, ISEP (École d''ingénieurs du numérique).

Le site est un travail de cours (APP Informatique). Il est destiné à la démonstration pédagogique et n''est pas un service ouvert au public au sens commercial.

Hébergement : serveur utilisé pour le projet de cours.

Pour nous écrire, utilisez la page Contact.

Les données enregistrées (compte, inscriptions, messages de contact) servent uniquement au fonctionnement de cette démonstration.', '2026-12-01 00:00:00');
