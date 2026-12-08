-- =============================================================
-- AgriTwin — Module 5 : données de démonstration (après module5_simulation.sql et module4_demo.sql)
-- Parcelles d'Ahmed : 1 Parcelle Nord, 2 Parcelle Agrumes, 3 Oliviers anciens, 4 Jeunes oliviers
-- Parcelles de Salma : 5 Champ de blé dur, 6 Potager
-- Les résultats ont été calculés avec SimulationC::calculerValeurs() (mêmes formules que l'application).
-- =============================================================

SET NAMES utf8mb4;
USE agritwin_db;

INSERT INTO simulation (id_simulation, nom, date_creation, superficie, pluie_mm, temperature, irrigation_mm, engrais_kg_ha, variation_prix, id_parcelle, id_culture) VALUES
(1, 'Pomme de terre irriguée', '2026-11-20 09:15:00', 3.00, 380, 20, 250, 180, 0, 1, 7),
(2, 'Pomme de terre en sec', '2026-11-20 09:40:00', 3.00, 180, 24, 0, 100, 15, 1, 7),
(3, 'Essai blé dur', '2026-11-22 16:05:00', 4.00, 380, 20, 80, 120, 0, 1, 1),
(4, 'Oliviers en année sèche', '2026-11-25 10:30:00', 7.00, 180, 24, 150, 60, 15, 4, 3),
(5, 'Oliveraie saison normale', '2026-11-25 10:50:00', 18.00, 380, 20, 100, 50, 0, 3, 3),
(6, 'Blé après un hiver pluvieux', '2026-11-28 14:00:00', 10.00, 600, 18, 0, 150, -10, 5, 1),
(7, 'Tomate sous canicule', '2026-12-01 08:20:00', 1.50, 120, 31, 400, 200, 20, 6, 5);

INSERT INTO resultat_simulation (id_simulation, date_calcul, parametres, rendement, production, eau_m3, cout, revenu, marge, risque, commentaire, retenu) VALUES
(1, '2026-11-20 09:15:00', '3,00 ha · pluie 380 mm · 20,0 °C · irrigation 150 mm · engrais 180 kg/ha · prix 0 %',
    36.26, 108.77, 4500, 29250, 48946.7, 19696.7, 'faible', 'Avec 150 mm, le rendement est un peu plus faible.', 0),
(1, '2026-11-20 09:45:00', '3,00 ha · pluie 380 mm · 20,0 °C · irrigation 250 mm · engrais 180 kg/ha · prix 0 %',
    37.63, 112.88, 7500, 29850, 50793.75, 20943.75, 'faible', 'Goutte-à-goutte 250 mm : bon compromis.', 1),
(2, '2026-11-20 09:40:00', '3,00 ha · pluie 180 mm · 24,0 °C · irrigation 0 mm · engrais 100 kg/ha · prix +15 %',
    10.05, 30.15, 0, 27750, 15604.74, -12145.26, 'élevé', 'Trop risqué sans irrigation.', 0),
(3, '2026-11-22 16:05:00', '4,00 ha · pluie 380 mm · 20,0 °C · irrigation 80 mm · engrais 120 kg/ha · prix 0 %',
    3, 12, 3200, 8240, 11400, 3160, 'faible', '', 0),
(4, '2026-11-25 10:30:00', '7,00 ha · pluie 180 mm · 24,0 °C · irrigation 0 mm · engrais 60 kg/ha · prix +15 %',
    1.38, 9.68, 0, 25550, 15589.01, -9960.99, 'élevé', 'Sans irrigation : marge négative.', 0),
(4, '2026-11-25 11:00:00', '7,00 ha · pluie 180 mm · 24,0 °C · irrigation 150 mm · engrais 60 kg/ha · prix +15 %',
    2.54, 17.75, 10500, 27650, 28579.85, 929.85, 'élevé', 'Il faut au moins 150 mm d''irrigation.', 1),
(5, '2026-11-25 10:50:00', '18,00 ha · pluie 380 mm · 20,0 °C · irrigation 100 mm · engrais 50 kg/ha · prix 0 %',
    4.04, 72.78, 18000, 68850, 101885.54, 33035.54, 'moyen', '', 0),
(6, '2026-11-28 14:00:00', '10,00 ha · pluie 600 mm · 18,0 °C · irrigation 0 mm · engrais 150 kg/ha · prix -10 %',
    2.96, 29.57, 0, 19750, 25281.28, 5531.28, 'faible', 'Bonne année attendue.', 1),
(7, '2026-12-01 08:20:00', '1,50 ha · pluie 120 mm · 31,0 °C · irrigation 400 mm · engrais 200 kg/ha · prix +20 %',
    26.39, 39.59, 6000, 15450, 21375.9, 5925.9, 'moyen', '', 0);
