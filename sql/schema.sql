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
	CONSTRAINT uq_utilisateur_email UNIQUE (email),
	CONSTRAINT ck_utilisateur_role CHECK (role IN ('membre', 'organisateur', 'admin')),
	CONSTRAINT ck_utilisateur_type CHECK (type_profil IN ('particulier', 'association', 'entreprise')),
	CONSTRAINT ck_utilisateur_statut CHECK (statut IN ('actif', 'suspendu'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categorie (
	id INT AUTO_INCREMENT PRIMARY KEY,
	nom VARCHAR(50) NOT NULL,
	CONSTRAINT uq_categorie_nom UNIQUE (nom)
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

-- Mot de passe en clair : uniquement pour cette démo (cours APP Info).
-- password_hash n'a pas encore été enseigné en cours.
INSERT INTO utilisateur (nom, email, mot_de_passe, role, type_profil, statut, date_inscription) VALUES
	('Alice Martin', 'alice@demo.fr', 'demo123', 'membre', 'particulier', 'actif', '2026-11-01 10:00:00'),
	('Bob Dupont', 'bob@demo.fr', 'demo123', 'organisateur', 'particulier', 'actif', '2026-11-02 11:00:00'),
	('Association Sportive de Lyon', 'asso@demo.fr', 'demo123', 'organisateur', 'association', 'actif', '2026-11-03 09:30:00'),
	('Administrateur', 'admin@demo.fr', 'demo123', 'admin', 'particulier', 'actif', '2026-11-01 08:00:00');

INSERT INTO activite (titre, description, lieu, ville, date_debut, heure_debut, nb_places, categorie_id, organisateur_id, date_creation) VALUES
	('Yoga au parc', 'Séance de yoga en plein air, tous niveaux. Apportez votre tapis.', 'Parc des Buttes-Chaumont', 'Paris', '2026-12-06', '10:00:00', 15, 1, 2, '2026-11-10 14:00:00'),
	('Visite du musée', 'Visite commentée d''une exposition temporaire, puis échange autour d''un café.', 'Musée d''Orsay', 'Paris', '2026-12-12', '14:00:00', 20, 2, 2, '2026-11-12 16:00:00'),
	('Atelier cuisine d''hiver', 'Préparer ensemble un menu de saison. Places limitées.', 'Cuisine partagée de la Croix-Rousse', 'Lyon', '2026-12-18', '18:30:00', 8, 5, 3, '2026-11-15 10:00:00'),
	('Foot entre amis', 'Match amical de football à 5 contre 5. Ballon fourni.', 'Terrain de la Tête d''Or', 'Lyon', '2027-01-10', '15:00:00', 10, 1, 3, '2026-11-18 12:00:00'),
	('Concert acoustique', 'Soirée de chansons françaises en petit comité.', 'Café des Arts', 'Marseille', '2026-12-20', '20:00:00', 30, 2, 2, '2026-11-20 09:00:00'),
	('Randonnée en forêt', 'Boucle de 12 km, rythme tranquille, pique-nique à midi.', 'Forêt de Fontainebleau', 'Fontainebleau', '2027-01-17', '09:00:00', 12, 4, 3, '2026-11-22 18:00:00');

INSERT INTO inscription (utilisateur_id, activite_id, date_inscription) VALUES
	(1, 1, '2026-11-20 15:10:00'),
	(1, 2, '2026-11-21 09:00:00'),
	(4, 1, '2026-11-22 11:30:00'),
	(1, 5, '2026-11-25 19:00:00');

INSERT INTO faq (question, reponse, ordre, publie) VALUES
	('Comment m''inscrire à une activité ?', 'Créez un compte, connectez-vous, ouvrez la fiche de l''activité, puis cliquez sur « Rejoindre cette activité ». Cela n''est possible que s''il reste des places.', 1, 1),
	('Puis-je annuler mon inscription ?', 'Oui, depuis la fiche de l''activité ou depuis la page « Mon compte ». La place redevient disponible.', 2, 1),
	('Comment publier une activité ?', 'Lors de l''inscription, choisissez le rôle « Organisateur ». Vous accédez alors à l''espace organisateur pour créer une activité, la modifier et suivre la liste des inscrits.', 3, 1),
	('Y a-t-il un paiement en ligne ?', 'Non. Cette version simplifiée ne gère pas les paiements. Les activités sont gratuites et l''inscription se fait directement sur le site.', 4, 1),
	('Comment modifier mon profil ?', 'Connectez-vous puis ouvrez la page « Mon compte ». Vous pouvez y modifier votre nom, votre adresse e-mail, votre type de profil et, si besoin, votre mot de passe.', 5, 1);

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
