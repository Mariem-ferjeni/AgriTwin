-- =============================================================
-- AgriTwin — Module 5 : Simulation et résultats
-- Migration à importer APRÈS agritwin_db.sql, module2_parcelles.sql et module4_cultures.sql.
-- Elle AJOUTE 2 tables, sans modifier les tables des autres modules.
--
--   parcelle (Module 2) 1 ──── 0..* simulation 0..* ──── 1 culture (Module 4)
--                                   simulation 1 ──── 1..* resultat_simulation
-- =============================================================

SET NAMES utf8mb4;
USE agritwin_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS resultat_simulation;
DROP TABLE IF EXISTS simulation;
DROP TABLE IF EXISTS scenario;                   -- ancienne version du module
SET FOREIGN_KEY_CHECKS = 1;

-- Une simulation = une culture testée sur une parcelle avec des paramètres choisis par l'agriculteur
CREATE TABLE simulation (
    id_simulation  INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(80)   NOT NULL,
    date_creation  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- Paramètres de simulation
    superficie     DECIMAL(10,2) NOT NULL,           -- surface simulée (ha)
    pluie_mm       INT           NOT NULL,           -- pluie attendue sur la saison (mm)
    temperature    DECIMAL(4,1)  NOT NULL,           -- température moyenne (°C)
    irrigation_mm  INT           NOT NULL,           -- irrigation prévue (mm sur la saison)
    engrais_kg_ha  INT           NOT NULL,           -- engrais (kg par hectare)
    variation_prix INT           NOT NULL DEFAULT 0, -- évolution du prix de vente (%)
    id_parcelle    INT           NOT NULL,
    id_culture     INT           NOT NULL,
    CONSTRAINT uq_simulation UNIQUE (id_parcelle, nom),     -- Règle SI4 : nom unique sur une parcelle
    -- Si la parcelle est supprimée, ses simulations (et leurs résultats) le sont aussi
    CONSTRAINT fk_simulation_parcelle FOREIGN KEY (id_parcelle)
        REFERENCES parcelle (id_parcelle) ON DELETE CASCADE,
    -- RESTRICT : impossible de supprimer une culture utilisée par une simulation
    CONSTRAINT fk_simulation_culture FOREIGN KEY (id_culture)
        REFERENCES culture (id_culture) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Un résultat = un calcul de la simulation à une date (historique des calculs)
CREATE TABLE resultat_simulation (
    id_resultat   INT AUTO_INCREMENT PRIMARY KEY,
    date_calcul   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    parametres    VARCHAR(255)  NOT NULL,            -- résumé des paramètres utilisés pour ce calcul
    rendement     DECIMAL(8,2)  NOT NULL,            -- t/ha
    production    DECIMAL(10,2) NOT NULL,            -- t
    eau_m3        INT           NOT NULL,            -- eau d'irrigation (m³)
    cout          DECIMAL(12,2) NOT NULL,            -- DT
    revenu        DECIMAL(12,2) NOT NULL,            -- DT
    marge         DECIMAL(12,2) NOT NULL,            -- DT (revenu - coût)
    risque        VARCHAR(10)   NOT NULL,            -- faible, moyen, élevé
    commentaire   VARCHAR(255)  NOT NULL DEFAULT '', -- note de l'agriculteur
    retenu        TINYINT(1)    NOT NULL DEFAULT 0,  -- Règle R3 : 1 seul résultat retenu par simulation
    id_simulation INT           NOT NULL,
    CONSTRAINT fk_resultat_simulation FOREIGN KEY (id_simulation)
        REFERENCES simulation (id_simulation) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
