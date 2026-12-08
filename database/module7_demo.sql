-- AgriTwin — Module 7 : données de démonstration (à importer après module7_journal.sql)
-- Parcelles : 1 Parcelle Nord, 2 Parcelle Agrumes, 3 Oliviers anciens, 4 Jeunes oliviers (Ahmed) ; 5 Champ de blé dur, 6 Potager (Salma)
SET NAMES utf8mb4;
USE agritwin_db;

INSERT INTO observation (id_observation, titre, type_observation, gravite, description, date_observation, id_parcelle) VALUES
(1, 'Feuilles jaunies sur les orangers', 'maladie', 'moyenne', 'Environ 15 arbres ont des feuilles jaunes entre les nervures, surtout côté sud. Suspicion de chlorose ferrique.', '2026-10-12', 2),
(2, 'Mouches de l''olive dans les pièges', 'ravageurs', 'élevée', 'Plus de 8 mouches par piège cette semaine sur les vieux oliviers. Quelques olives piquées.', '2026-09-20', 3),
(3, 'Sol très sec en surface', 'sécheresse', 'moyenne', 'Le sol est craquelé sur 5 cm après trois semaines sans pluie. Les jeunes plants commencent à flétrir l''après-midi.', '2026-11-25', 4),
(4, 'Bonne levée du blé', 'croissance', 'faible', 'Levée régulière sur toute la parcelle, environ 250 plants par m².', '2026-11-30', 5),
(5, 'Pucerons sur les tomates', 'ravageurs', 'moyenne', 'Colonies de pucerons sous les feuilles de 20 pieds de tomate près de la haie.', '2026-11-18', 6),
(6, 'Goutteur bouché sur la ligne 3', 'irrigation', 'faible', 'Trois goutteurs ne débitent plus sur la ligne 3 de la Parcelle Nord.', '2026-12-02', 1);

INSERT INTO action_agricole (nom_action, description, date_action, statut, id_observation) VALUES
('Analyse de sol', 'Prélèvement envoyé au laboratoire pour mesurer le pH et le fer.', '2026-10-15', 'terminée', 1),
('Apport de chélate de fer', 'Apport au pied de chaque arbre touché, selon le résultat de l''analyse.', '2026-10-28', 'terminée', 1),
('Traitement ciblé contre la mouche', 'Pulvérisation par taches sur une branche par arbre.', '2026-09-22', 'terminée', 2),
('Contrôle des pièges', 'Compter de nouveau les mouches une semaine après le traitement.', '2026-09-29', 'terminée', 2),
('Irrigation d''appoint', 'Deux arrosages de 20 mm à une semaine d''intervalle.', '2026-11-26', 'en cours', 3),
('Pose de paillage', 'Paillage au pied des jeunes oliviers pour garder l''humidité.', '2026-12-10', 'planifiée', 3),
('Lâcher de coccinelles', 'Lutte biologique : 500 larves de coccinelles sur la zone touchée.', '2026-11-20', 'terminée', 5),
('Nettoyage des goutteurs', 'Démonter et nettoyer les goutteurs bouchés, vérifier le filtre.', '2026-12-06', 'planifiée', 6);
