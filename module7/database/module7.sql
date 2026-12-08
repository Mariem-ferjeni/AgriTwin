USE agritwin;

CREATE TABLE IF NOT EXISTS observation (
    id_observation INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    type_observation VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    date_observation DATE NOT NULL,
    id_parcelle INT NOT NULL,

    INDEX idx_observation_parcelle (id_parcelle),

    CONSTRAINT fk_observation_parcelle
    FOREIGN KEY (id_parcelle)
    REFERENCES parcelle(id_parcelle)
    ON UPDATE CASCADE
    ON DELETE RESTRICT

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS action_agricole (
    id_action INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_action VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    date_action DATE NOT NULL,

    statut ENUM(
        'Planifiée',
        'En cours',
        'Terminée'
    ) NOT NULL DEFAULT 'Planifiée',

    id_observation INT UNSIGNED NOT NULL,

    INDEX idx_action_observation (id_observation),

    CONSTRAINT fk_action_observation
    FOREIGN KEY (id_observation)
    REFERENCES observation(id_observation)
    ON UPDATE CASCADE
    ON DELETE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;