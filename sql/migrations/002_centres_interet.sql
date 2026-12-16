-- Les comptes déjà présents reçoivent la date du jour et ne voient pas l'étape.
-- La nouvelle inscription écrit explicitement NULL.
ALTER TABLE utilisateur ADD COLUMN IF NOT EXISTS interets_choisis_le DATETIME NULL DEFAULT CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS interet (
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
