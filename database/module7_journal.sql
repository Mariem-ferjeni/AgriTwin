-- =============================================================
-- AgriTwin — Module 7 : Journal de bord (Observation, Action_Agricole)
-- Migration à importer APRÈS agritwin_db.sql et module2_parcelles.sql (une observation est faite sur une parcelle).
--
--   parcelle (Module 2) 1 ──── 0..* observation 1 ──── 0..* action_agricole
-- =============================================================

SET NAMES utf8mb4;
USE agritwin_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS action_agricole;
DROP TABLE IF EXISTS observation;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE observation (
    id_observation   INT AUTO_INCREMENT PRIMARY KEY,
    titre            VARCHAR(150) NOT NULL,
    type_observation VARCHAR(20)  NOT NULL,     -- maladie, sécheresse, croissance, sol, ravageurs, irrigation, autre
    gravite          VARCHAR(10)  NOT NULL,     -- faible, moyenne, élevée
    description      TEXT         NOT NULL,
    date_observation DATE         NOT NULL,
    photo            VARCHAR(60)  NULL,         -- nom du fichier dans View/assets/uploads/ (facultatif)
    id_parcelle      INT          NOT NULL,
    CONSTRAINT fk_observation_parcelle FOREIGN KEY (id_parcelle)
        REFERENCES parcelle(id_parcelle) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE action_agricole (
    id_action      INT AUTO_INCREMENT PRIMARY KEY,
    nom_action     VARCHAR(150) NOT NULL,
    description    VARCHAR(500) NOT NULL DEFAULT '',
    date_action    DATE         NOT NULL,
    statut         VARCHAR(12)  NOT NULL DEFAULT 'planifiée',   -- planifiée, en cours, terminée
    id_observation INT          NOT NULL,
    CONSTRAINT fk_action_observation FOREIGN KEY (id_observation)
        REFERENCES observation(id_observation) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
