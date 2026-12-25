-- =========================================================
-- AgriTwin : messagerie interne (agriculteur <-> administration)
-- Ajoute UNE table : message. Aucune table existante n'est modifiée, aucune donnée n'est supprimée.
-- Import : phpMyAdmin > base agritwin_db > onglet Importer. Le script peut être relancé sans risque.
--
-- Une conversation = tous les messages qui ont le même id_utilisateur (l'agriculteur).
-- id_expediteur = id_utilisateur : message de l'agriculteur ; sinon : réponse de l'administration.
-- =========================================================

CREATE TABLE IF NOT EXISTS `message` (
  `id_message` int(11) NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) NOT NULL COMMENT 'Agriculteur à qui appartient la conversation',
  `id_expediteur` int(11) DEFAULT NULL COMMENT 'Auteur du message (vide si cet administrateur a été supprimé)',
  `contenu` text NOT NULL,
  `date_envoi` datetime NOT NULL DEFAULT current_timestamp(),
  `lu` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0 = non lu, 1 = lu par le destinataire',
  PRIMARY KEY (`id_message`),
  KEY `idx_message_conversation` (`id_utilisateur`, `lu`),
  KEY `fk_message_expediteur` (`id_expediteur`),
  -- Agriculteur supprimé : sa conversation est supprimée avec lui
  CONSTRAINT `fk_message_utilisateur` FOREIGN KEY (`id_utilisateur`)
    REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE,
  -- Administrateur supprimé : ses réponses restent dans l'historique
  CONSTRAINT `fk_message_expediteur` FOREIGN KEY (`id_expediteur`)
    REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
