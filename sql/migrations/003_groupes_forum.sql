-- Les anciennes inscriptions représentent chacune une personne.
ALTER TABLE inscription ADD COLUMN IF NOT EXISTS nb_participants INT NOT NULL DEFAULT 1 CHECK (nb_participants >= 1);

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

-- À appliquer une seule fois, avant la mise en service de la nouvelle version.
UPDATE utilisateur SET role = 'organisateur' WHERE type_profil = 'association' AND role = 'membre';

-- Ne remplacer que les textes initiaux, sans écraser les réponses personnalisées.
UPDATE faq SET reponse = 'Oui, depuis la fiche de l''activité ou depuis la page « Mon compte ». Toutes les places réservées sont alors libérées.'
	WHERE question = 'Puis-je annuler mon inscription ?' AND reponse = 'Oui, depuis la fiche de l''activité ou depuis la page « Mon compte ». La place redevient disponible.';
UPDATE faq SET reponse = 'Lors de l''inscription, choisissez le rôle « Organisateur ». Les associations disposent automatiquement de ce rôle. Vous accédez alors à l''espace organisateur pour créer une activité, la modifier et suivre la liste des inscrits.'
	WHERE question = 'Comment publier une activité ?' AND reponse = 'Lors de l''inscription, choisissez le rôle « Organisateur ». Vous accédez alors à l''espace organisateur pour créer une activité, la modifier et suivre la liste des inscrits.';
UPDATE faq SET reponse = 'Connectez-vous puis ouvrez la page « Mon compte ». Vous pouvez y modifier votre nom, votre type de profil et votre mot de passe. Votre adresse e-mail et votre identifiant restent fixes.'
	WHERE question = 'Comment modifier mon profil ?' AND reponse = 'Connectez-vous puis ouvrez la page « Mon compte ». Vous pouvez y modifier votre nom, votre adresse e-mail, votre type de profil et, si besoin, votre mot de passe.';
