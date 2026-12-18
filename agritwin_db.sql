-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 08 déc. 2026 à 09:52
-- Version du serveur : 10.4.24-MariaDB
-- Version de PHP : 8.1.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `agritwin_db`
--

-- --------------------------------------------------------

--
-- Structure de la table `action_agricole`
--

CREATE TABLE `action_agricole` (
  `id_action` int(11) NOT NULL,
  `nom_action` varchar(150) NOT NULL,
  `description` varchar(500) NOT NULL DEFAULT '',
  `date_action` date NOT NULL,
  `statut` varchar(12) NOT NULL DEFAULT 'planifiée',
  `id_observation` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `action_agricole`
--

INSERT INTO `action_agricole` (`id_action`, `nom_action`, `description`, `date_action`, `statut`, `id_observation`) VALUES
(1, 'Analyse de sol', 'Prélèvement envoyé au laboratoire pour mesurer le pH et le fer.', '2026-10-15', 'terminée', 1),
(2, 'Apport de chélate de fer', 'Apport au pied de chaque arbre touché, selon le résultat de l\'analyse.', '2026-10-28', 'terminée', 1),
(3, 'Traitement ciblé contre la mouche', 'Pulvérisation par taches sur une branche par arbre.', '2026-09-22', 'terminée', 2),
(4, 'Contrôle des pièges', 'Compter de nouveau les mouches une semaine après le traitement.', '2026-09-29', 'terminée', 2),
(5, 'Irrigation d\'appoint', 'Deux arrosages de 20 mm à une semaine d\'intervalle.', '2026-11-26', 'en cours', 3),
(6, 'Pose de paillage', 'Paillage au pied des jeunes oliviers pour garder l\'humidité.', '2026-12-10', 'planifiée', 3),
(7, 'Lâcher de coccinelles', 'Lutte biologique : 500 larves de coccinelles sur la zone touchée.', '2026-11-20', 'terminée', 5),
(8, 'Nettoyage des goutteurs', 'Démonter et nettoyer les goutteurs bouchés, vérifier le filtre.', '2026-12-06', 'planifiée', 6);

-- --------------------------------------------------------

--
-- Structure de la table `categorie_conseil`
--

CREATE TABLE `categorie_conseil` (
  `id_categorie_conseil` int(11) NOT NULL,
  `nom` varchar(60) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `categorie_conseil`
--

INSERT INTO `categorie_conseil` (`id_categorie_conseil`, `nom`, `description`) VALUES
(1, 'Irrigation', 'Gérer l\'eau : quand et combien arroser, goutte-à-goutte, économies d\'eau.'),
(2, 'Protection des cultures', 'Maladies, ravageurs et traitements raisonnés.'),
(3, 'Fertilisation', 'Engrais, fumure organique et besoins des cultures.'),
(4, 'Sol et travail du sol', 'Labour, rotation, matière organique et lutte contre l\'érosion.'),
(5, 'Récolte et stockage', 'Choisir le bon moment de récolte et bien conserver la production.');

-- --------------------------------------------------------

--
-- Structure de la table `categorie_culture`
--

CREATE TABLE `categorie_culture` (
  `id_categorie` int(11) NOT NULL,
  `nom_categorie` varchar(60) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `categorie_culture`
--

INSERT INTO `categorie_culture` (`id_categorie`, `nom_categorie`, `description`) VALUES
(1, 'Céréales', 'Plantes cultivées pour leurs grains : blé, orge, avoine…'),
(2, 'Arbres fruitiers', 'Cultures pérennes : oliviers, agrumes, amandiers…'),
(3, 'Maraîchage', 'Légumes cultivés en plein champ ou sous serre.'),
(4, 'Fourrages', 'Cultures destinées à l\'alimentation du bétail.'),
(5, 'teste', '');

-- --------------------------------------------------------

--
-- Structure de la table `conseil_agricole`
--

CREATE TABLE `conseil_agricole` (
  `id_conseil` int(11) NOT NULL,
  `titre` varchar(150) NOT NULL,
  `contenu` text NOT NULL,
  `type_culture` varchar(40) NOT NULL,
  `saison` varchar(20) NOT NULL,
  `statut` varchar(12) NOT NULL DEFAULT 'en attente',
  `date_creation` date NOT NULL,
  `date_publication` date DEFAULT NULL,
  `id_categorie_conseil` int(11) NOT NULL,
  `id_utilisateur` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `conseil_agricole`
--

INSERT INTO `conseil_agricole` (`id_conseil`, `titre`, `contenu`, `type_culture`, `saison`, `statut`, `date_creation`, `date_publication`, `id_categorie_conseil`, `id_utilisateur`) VALUES
(1, 'Arroser tôt le matin en été', 'En été, arrosez entre 5 h et 8 h du matin : l\'évaporation est faible et les feuilles sèchent vite, ce qui limite les maladies. Évitez l\'arrosage en plein soleil, qui gaspille jusqu\'à 30 % de l\'eau.', 'Maraîchage', 'été', 'publié', '2026-06-01', '2026-06-02', 1, 1),
(2, 'Passer au goutte-à-goutte pour les oliviers', 'Le goutte-à-goutte apporte l\'eau directement aux racines et économise 40 à 60 % d\'eau par rapport à l\'irrigation par submersion. Placez deux goutteurs par jeune olivier et quatre pour un arbre adulte.', 'Arbres fruitiers', 'toute l\'année', 'publié', '2026-03-10', '2026-03-12', 1, 1),
(3, 'Surveiller la septoriose du blé', 'Après un hiver doux et pluvieux, inspectez les feuilles du blé dur chaque semaine : des taches brunes avec des points noirs signalent la septoriose. Traitez seulement si plus de 20 % des feuilles sont touchées.', 'Céréales', 'printemps', 'publié', '2026-02-15', '2026-02-20', 2, 1),
(4, 'Piéger la mouche de l\'olive', 'Installez des pièges jaunes englués dès juillet, à raison d\'un piège pour dix arbres. Au-delà de cinq mouches par piège et par semaine, un traitement ciblé est conseillé.', 'Arbres fruitiers', 'été', 'publié', '2026-06-20', '2026-06-21', 2, 1),
(5, 'Fractionner l\'azote sur les céréales', 'Apportez l\'azote en deux ou trois fois (tallage, montaison) plutôt qu\'en une seule dose : la plante l\'utilise mieux et on évite les pertes par lessivage après les pluies.', 'Céréales', 'hiver', 'publié', '2026-01-05', '2026-01-06', 3, 1),
(6, 'Ajouter du compost avant les semis', 'Un apport de 20 à 30 tonnes de compost par hectare améliore la structure du sol et sa capacité à retenir l\'eau, surtout sur les sols sableux.', 'Toutes cultures', 'automne', 'publié', '2026-09-01', '2026-09-03', 3, 1),
(7, 'Alterner céréales et légumineuses', 'Après un blé, semez une légumineuse (pois chiche, fève) : elle enrichit le sol en azote et casse le cycle des maladies des céréales. Nous l\'appliquons à Nabeul depuis trois ans avec de bons résultats.', 'Céréales', 'automne', 'publié', '2026-09-15', '2026-09-18', 4, 2),
(8, 'Récolter les oranges au bon moment', 'Goûtez quelques fruits avant de récolter toute la parcelle : la couleur ne suffit pas. Un fruit prêt se détache facilement et son jus est sucré.', 'Arbres fruitiers', 'hiver', 'en attente', '2026-11-28', NULL, 5, 2),
(9, 'Pailler le potager contre la chaleur', 'Un paillage de paille ou de feuilles sèches garde la fraîcheur du sol et réduit les arrosages.', 'Maraîchage', 'été', 'refusé', '2026-10-10', NULL, 1, 3),
(16, 'testtttt', 'testttedfghjkjghfgedftdqiefvOUVFZEBOZEUVFPezbfvpizeyfvbogzuegfvaizuevfuequvuif', 'Toutes cultures', 'printemps', 'refusé', '2026-12-06', NULL, 3, 4);

-- --------------------------------------------------------

--
-- Structure de la table `culture`
--

CREATE TABLE `culture` (
  `id_culture` int(11) NOT NULL,
  `nom` varchar(80) NOT NULL,
  `type_culture` varchar(20) NOT NULL,
  `variete` varchar(80) NOT NULL,
  `saison` varchar(20) NOT NULL,
  `duree_cycle` int(11) NOT NULL,
  `description` varchar(500) NOT NULL DEFAULT '',
  `id_categorie` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `culture`
--

INSERT INTO `culture` (`id_culture`, `nom`, `type_culture`, `variete`, `saison`, `duree_cycle`, `description`, `id_categorie`) VALUES
(1, 'Blé dur', 'annuelle', 'Karim', 'hiver', 210, 'Variété tunisienne très répandue dans le Nord-Ouest.', 1),
(2, 'Orge', 'annuelle', 'Rihane', 'hiver', 180, 'Bonne résistance à la sécheresse.', 1),
(3, 'Olivier', 'pérenne', 'Chemlali', 'toute l\'année', 365, 'Variété du Sahel, huile d\'excellente qualité.', 2),
(4, 'Oranger', 'pérenne', 'Maltaise', 'hiver', 365, 'Orange typique du Cap Bon.', 2),
(5, 'Tomate', 'annuelle', 'Rio Grande', 'printemps', 120, 'Tomate de plein champ pour la transformation.', 3),
(6, 'Piment', 'annuelle', 'Baklouti', 'printemps', 150, 'Piment doux du Sahel.', 3),
(7, 'Pomme de terre', 'annuelle', 'Spunta', 'automne', 100, 'Arrière-saison, récolte en hiver.', 3),
(8, 'Luzerne', 'pérenne', 'Gabès', 'printemps', 60, 'Fourrage riche en protéines, plusieurs coupes par an.', 4),
(9, 'teset', 'annuelle', 'teste', 'printemps', 21, '', 5),
(10, 'Palmier dattier', 'pérenne', 'Deglet Nour', 'printemps', 365, 'Palmier des oasis du sud tunisien (Tozeur, Kébili). Rejets plantés au printemps, dattes récoltées d\'octobre à décembre ; besoin en eau élevé (irrigation).', 2),
(11, 'Palmier dattier', 'pérenne', 'Alig', 'printemps', 365, 'Variété tunisienne de dattes demi-molles, cultivée dans les mêmes oasis que la Deglet Nour.', 2);

-- --------------------------------------------------------

--
-- Structure de la table `exploitation`
--

CREATE TABLE `exploitation` (
  `id_exploitation` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `localisation` varchar(150) NOT NULL,
  `superficie_totale` decimal(10,2) NOT NULL,
  `description` varchar(500) NOT NULL DEFAULT '',
  `id_utilisateur` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `exploitation`
--

INSERT INTO `exploitation` (`id_exploitation`, `nom`, `localisation`, `superficie_totale`, `description`, `id_utilisateur`) VALUES
(1, 'Domaine Ben Ali', 'Nabeul', '12.50', 'Maraîchage et agrumes au Cap Bon.', 2),
(2, 'Oliveraie El Jem', 'Mahdia', '30.00', 'Oliviers en sec, récolte d\'hiver.', 2),
(3, 'Ferme Trabelsi', 'Béja', '20.00', 'Céréales (blé dur) et légumineuses.', 3),
(4, 'Ferme Agricole de Chorfech', 'Chorfech, Sidi Thabet, Ariana, Tunisie', '3.80', 'Exploitation agricole spécialisée dans la culture des oliviers et des grenadiers, avec une production fruitière adaptée aux conditions climatiques de la région de Sidi Thabet.', 4),
(6, 'tesssttttttttttt', 'testttttttt', '12.00', '', 4),
(7, 'Exploitation agricole de Tozeur', 'Tozeur', '15.00', '', 2);

-- --------------------------------------------------------

--
-- Structure de la table `intervention`
--

CREATE TABLE `intervention` (
  `id_intervention` int(11) NOT NULL,
  `type_intervention` varchar(30) NOT NULL,
  `date_intervention` date NOT NULL,
  `statut` varchar(12) NOT NULL,
  `cout` decimal(10,2) NOT NULL DEFAULT 0.00,
  `description` varchar(255) NOT NULL DEFAULT '',
  `id_parcelle` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `intervention`
--

INSERT INTO `intervention` (`id_intervention`, `type_intervention`, `date_intervention`, `statut`, `cout`, `description`, `id_parcelle`) VALUES
(1, 'labour', '2026-10-05', 'réalisée', '450.00', 'Labour profond avant la plantation des pommes de terre.', 1),
(2, 'fertilisation', '2026-10-12', 'réalisée', '380.00', 'Fumier bien décomposé, 20 t/ha.', 1),
(3, 'irrigation', '2026-11-20', 'réalisée', '120.00', 'Goutte-à-goutte, 3 heures.', 1),
(4, 'traitement', '2026-12-15', 'planifiée', '260.00', 'Traitement préventif contre le mildiou.', 1),
(5, 'taille', '2026-02-10', 'réalisée', '600.00', 'Taille des orangers après la récolte.', 2),
(6, 'récolte', '2026-12-20', 'planifiée', '1500.00', 'Récolte des oranges Maltaise (main-d\'œuvre).', 2),
(7, 'récolte', '2026-11-25', 'réalisée', '2400.00', 'Récolte des olives, 12 ouvriers sur 3 jours.', 3),
(8, 'taille', '2027-01-15', 'planifiée', '900.00', 'Taille d\'entretien des vieux oliviers.', 3),
(9, 'irrigation', '2026-09-10', 'réalisée', '300.00', 'Irrigation d\'appoint des jeunes oliviers.', 4),
(10, 'semis', '2026-11-10', 'réalisée', '850.00', 'Semis du blé dur Karim, 180 kg/ha.', 5),
(11, 'désherbage', '2027-01-20', 'planifiée', '400.00', 'Désherbage chimique sélectif.', 5),
(12, 'irrigation', '2026-11-28', 'réalisée', '90.00', 'Arrosage du potager.', 6),
(13, 'fertilisation', '2026-12-06', 'planifiée', '100.00', '', 4);

-- --------------------------------------------------------

--
-- Structure de la table `notification`
--

CREATE TABLE `notification` (
  `id_notification` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `lien` varchar(120) NOT NULL DEFAULT '',
  `lue` tinyint(1) NOT NULL DEFAULT 0,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `id_utilisateur` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `notification`
--

INSERT INTO `notification` (`id_notification`, `message`, `lien`, `lue`, `date_creation`, `id_utilisateur`) VALUES
(14, 'Nouveau conseil pour vos cultures : « testeeee »', 'conseil.php?id=15', 1, '2026-12-06 13:33:55', 2),
(15, 'Nouveau conseil pour vos cultures : « testeeee »', 'conseil.php?id=15', 0, '2026-12-06 13:33:55', 3),
(16, 'Nouveau conseil pour vos cultures : « testeeee »', 'conseil.php?id=15', 1, '2026-12-06 13:33:55', 4),
(17, 'Nouveau conseil pour vos cultures : « testeeee »', 'conseil.php?id=15', 0, '2026-12-06 13:33:55', 5),
(21, 'Conseil à valider : « testtttt » (mariem)', 'listeConseils.php', 1, '2026-12-06 13:35:56', 1),
(22, 'Votre conseil « testtttt » a été refusé.', 'mesConseils.php', 1, '2026-12-06 13:36:31', 4);

-- --------------------------------------------------------

--
-- Structure de la table `observation`
--

CREATE TABLE `observation` (
  `id_observation` int(11) NOT NULL,
  `titre` varchar(150) NOT NULL,
  `type_observation` varchar(20) NOT NULL,
  `gravite` varchar(10) NOT NULL,
  `description` text NOT NULL,
  `date_observation` date NOT NULL,
  `photo` varchar(60) DEFAULT NULL,
  `id_parcelle` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `observation`
--

INSERT INTO `observation` (`id_observation`, `titre`, `type_observation`, `gravite`, `description`, `date_observation`, `photo`, `id_parcelle`) VALUES
(1, 'Feuilles jaunies sur les orangers', 'maladie', 'moyenne', 'Environ 15 arbres ont des feuilles jaunes entre les nervures, surtout côté sud. Suspicion de chlorose ferrique.', '2026-10-12', NULL, 2),
(2, 'Mouches de l\'olive dans les pièges', 'ravageurs', 'élevée', 'Plus de 8 mouches par piège cette semaine sur les vieux oliviers. Quelques olives piquées.', '2026-09-20', NULL, 3),
(3, 'Sol très sec en surface', 'sécheresse', 'moyenne', 'Le sol est craquelé sur 5 cm après trois semaines sans pluie. Les jeunes plants commencent à flétrir l\'après-midi.', '2026-11-25', NULL, 4),
(4, 'Bonne levée du blé', 'croissance', 'faible', 'Levée régulière sur toute la parcelle, environ 250 plants par m².', '2026-11-30', NULL, 5),
(5, 'Pucerons sur les tomates', 'ravageurs', 'moyenne', 'Colonies de pucerons sous les feuilles de 20 pieds de tomate près de la haie.', '2026-11-18', NULL, 6),
(6, 'Goutteur bouché sur la ligne 3', 'irrigation', 'faible', 'Trois goutteurs ne débitent plus sur la ligne 3 de la Parcelle Nord.', '2026-12-02', NULL, 1);

-- --------------------------------------------------------

--
-- Structure de la table `parcelle`
--

CREATE TABLE `parcelle` (
  `id_parcelle` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `superficie` decimal(10,2) NOT NULL,
  `localisation` varchar(150) NOT NULL,
  `type_sol` varchar(30) NOT NULL,
  `id_exploitation` int(11) NOT NULL,
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `parcelle`
--

INSERT INTO `parcelle` (`id_parcelle`, `nom`, `superficie`, `localisation`, `type_sol`, `id_exploitation`, `latitude`, `longitude`) VALUES
(1, 'Parcelle Nord', '4.00', 'Nabeul - route de Béni Khiar', 'sableux', 1, '36.456100', '10.735700'),
(2, 'Parcelle Agrumes', '5.50', 'Nabeul - Dar Chaabane', 'limoneux', 1, '36.463200', '10.760400'),
(3, 'Oliviers anciens', '18.00', 'El Jem - secteur Est', 'calcaire', 2, '35.298500', '10.730200'),
(4, 'Jeunes oliviers', '7.00', 'El Jem - secteur Ouest', 'calcaire', 2, '35.294900', '10.692800'),
(5, 'Champ de blé dur', '12.00', 'Béja - plaine de Medjez', 'argileux', 3, '36.645800', '9.609700'),
(6, 'Potager', '2.50', 'Béja - près de la ferme', 'humifère', 3, '36.733300', '9.184300'),
(9, 'Parcelle Oliviers Nord', '1.50', 'Chorfech, Sidi Thabet, Ariana, Tunisie', 'argileux', 4, '36.900000', '10.050000'),
(11, 'teste', '3.00', 'teste', 'argileux', 1, NULL, NULL),
(12, 'testttttttt', '3.00', 'testttttt', 'calcaire', 6, NULL, NULL),
(13, 'Parcelle de palmiers Deglet Nour', '1.50', 'Tozeur', 'sableux', 7, '33.942400', '8.103500');

-- --------------------------------------------------------

--
-- Structure de la table `plantation`
--

CREATE TABLE `plantation` (
  `id_plantation` int(11) NOT NULL,
  `date_plantation` date NOT NULL,
  `superficie` decimal(10,2) NOT NULL,
  `id_parcelle` int(11) NOT NULL,
  `id_culture` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `plantation`
--

INSERT INTO `plantation` (`id_plantation`, `date_plantation`, `superficie`, `id_parcelle`, `id_culture`) VALUES
(1, '2026-10-15', '3.00', 1, 7),
(2, '2025-01-20', '5.50', 2, 4),
(3, '2010-03-01', '18.00', 3, 3),
(4, '2024-02-10', '7.00', 4, 3),
(5, '2026-11-10', '10.00', 5, 1),
(6, '2026-03-15', '1.50', 6, 5),
(7, '2026-03-20', '1.00', 6, 6),
(9, '2026-12-06', '2.00', 12, 8);

-- --------------------------------------------------------

--
-- Structure de la table `recommandation_semence`
--

CREATE TABLE `recommandation_semence` (
  `id_recommandation` int(11) NOT NULL,
  `date_recommandation` date NOT NULL,
  `niveau_adaptabilite` tinyint(4) NOT NULL,
  `statut` varchar(10) NOT NULL DEFAULT 'proposée',
  `commentaire` varchar(255) NOT NULL DEFAULT '',
  `id_parcelle` int(11) NOT NULL,
  `id_semence` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `recommandation_semence`
--

INSERT INTO `recommandation_semence` (`id_recommandation`, `date_recommandation`, `niveau_adaptabilite`, `statut`, `commentaire`, `id_parcelle`, `id_semence`) VALUES
(1, '2026-09-20', 76, 'acceptée', 'Semée en octobre sur 3 ha.', 1, 6),
(2, '2026-11-15', 100, 'proposée', '', 1, 3),
(3, '2026-09-20', 39, 'refusée', 'Sol trop sableux pour le blé.', 1, 1),
(4, '2026-11-18', 76, 'proposée', 'À essayer entre les rangs d\'orangers.', 2, 4),
(5, '2026-11-02', 92, 'proposée', '', 3, 7),
(6, '2026-10-01', 92, 'acceptée', 'Remplacera Karim l\'an prochain.', 5, 2),
(7, '2026-11-21', 92, 'proposée', 'Bonne rotation après le blé.', 5, 8),
(8, '2026-03-01', 76, 'acceptée', '', 6, 5),
(9, '2026-12-06', 76, 'proposée', 'teste', 2, 5);

-- --------------------------------------------------------

--
-- Structure de la table `resultat_simulation`
--

CREATE TABLE `resultat_simulation` (
  `id_resultat` int(11) NOT NULL,
  `date_calcul` datetime NOT NULL DEFAULT current_timestamp(),
  `parametres` varchar(255) NOT NULL,
  `rendement` decimal(8,2) NOT NULL,
  `production` decimal(10,2) NOT NULL,
  `eau_m3` int(11) NOT NULL,
  `cout` decimal(12,2) NOT NULL,
  `revenu` decimal(12,2) NOT NULL,
  `marge` decimal(12,2) NOT NULL,
  `risque` varchar(10) NOT NULL,
  `commentaire` varchar(255) NOT NULL DEFAULT '',
  `retenu` tinyint(1) NOT NULL DEFAULT 0,
  `id_simulation` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `resultat_simulation`
--

INSERT INTO `resultat_simulation` (`id_resultat`, `date_calcul`, `parametres`, `rendement`, `production`, `eau_m3`, `cout`, `revenu`, `marge`, `risque`, `commentaire`, `retenu`, `id_simulation`) VALUES
(1, '2026-11-20 09:15:00', '3,00 ha · pluie 380 mm · 20,0 °C · irrigation 150 mm · engrais 180 kg/ha · prix 0 %', '36.26', '108.77', 4500, '29250.00', '48946.70', '19696.70', 'faible', 'Avec 150 mm, le rendement est un peu plus faible.', 0, 1),
(2, '2026-11-20 09:45:00', '3,00 ha · pluie 380 mm · 20,0 °C · irrigation 250 mm · engrais 180 kg/ha · prix 0 %', '37.63', '112.88', 7500, '29850.00', '50793.75', '20943.75', 'faible', 'Goutte-à-goutte 250 mm : bon compromis.', 1, 1),
(3, '2026-11-20 09:40:00', '3,00 ha · pluie 180 mm · 24,0 °C · irrigation 0 mm · engrais 100 kg/ha · prix +15 %', '10.05', '30.15', 0, '27750.00', '15604.74', '-12145.26', 'élevé', 'Trop risqué sans irrigation.', 0, 2),
(4, '2026-11-22 16:05:00', '4,00 ha · pluie 380 mm · 20,0 °C · irrigation 80 mm · engrais 120 kg/ha · prix 0 %', '3.00', '12.00', 3200, '8240.00', '11400.00', '3160.00', 'faible', '', 0, 3),
(5, '2026-11-25 10:30:00', '7,00 ha · pluie 180 mm · 24,0 °C · irrigation 0 mm · engrais 60 kg/ha · prix +15 %', '1.38', '9.68', 0, '25550.00', '15589.01', '-9960.99', 'élevé', 'Sans irrigation : marge négative.', 0, 4),
(6, '2026-11-25 11:00:00', '7,00 ha · pluie 180 mm · 24,0 °C · irrigation 150 mm · engrais 60 kg/ha · prix +15 %', '2.54', '17.75', 10500, '27650.00', '28579.85', '929.85', 'élevé', 'Il faut au moins 150 mm d\'irrigation.', 1, 4),
(7, '2026-11-25 10:50:00', '18,00 ha · pluie 380 mm · 20,0 °C · irrigation 100 mm · engrais 50 kg/ha · prix 0 %', '4.04', '72.78', 18000, '68850.00', '101885.54', '33035.54', 'moyen', '', 0, 5),
(8, '2026-11-28 14:00:00', '10,00 ha · pluie 600 mm · 18,0 °C · irrigation 0 mm · engrais 150 kg/ha · prix -10 %', '2.96', '29.57', 0, '19750.00', '25281.28', '5531.28', 'faible', 'Bonne année attendue.', 1, 6),
(9, '2026-12-01 08:20:00', '1,50 ha · pluie 120 mm · 31,0 °C · irrigation 400 mm · engrais 200 kg/ha · prix +20 %', '26.39', '39.59', 6000, '15450.00', '21375.90', '5925.90', 'moyen', '', 0, 7),
(10, '2026-12-06 13:19:20', '2,00 ha · pluie 120 mm · 31,0 °C · irrigation 0 mm · engrais 100 kg/ha · prix +20 %', '1.27', '2.54', 0, '3500.00', '855.04', '-2644.96', 'élevé', '', 0, 8),
(11, '2026-12-06 13:22:26', '1,00 ha · pluie 380 mm · 20,0 °C · irrigation 0 mm · engrais 100 kg/ha · prix 0 %', '23.58', '23.58', 0, '9250.00', '10609.77', '1359.77', 'moyen', '', 0, 9),
(12, '2026-12-06 13:22:43', '1,00 ha · pluie 380 mm · 20,0 °C · irrigation 0 mm · engrais 100 kg/ha · prix 0 %', '23.58', '23.58', 0, '9250.00', '10609.77', '1359.77', 'moyen', '', 0, 9),
(13, '2026-12-06 13:22:59', '1,00 ha · pluie 380 mm · 20,0 °C · irrigation 0 mm · engrais 100 kg/ha · prix 0 %', '3.42', '3.42', 0, '3750.00', '4788.00', '1038.00', 'élevé', '', 0, 9),
(14, '2026-12-06 13:23:12', '1,00 ha · pluie 380 mm · 20,0 °C · irrigation 0 mm · engrais 100 kg/ha · prix 0 %', '2.47', '2.47', 0, '1850.00', '2346.50', '496.50', 'faible', '', 0, 9),
(15, '2026-12-06 13:23:29', '1,00 ha · pluie 380 mm · 20,0 °C · irrigation 0 mm · engrais 100 kg/ha · prix 0 %', '5.56', '5.56', 0, '1750.00', '1556.10', '-193.90', 'élevé', '', 0, 9),
(17, '2026-12-06 13:59:15', '2,00 ha · pluie 100 mm · 32,0 °C · irrigation 1400 mm · engrais 150 kg/ha · prix 0 %', '8.30', '16.60', 28000, '18350.00', '66400.00', '48050.00', 'faible', '', 0, 11),
(18, '2026-12-06 14:00:26', '1,50 ha · pluie 100 mm · 32,0 °C · irrigation 1400 mm · engrais 150 kg/ha · prix 0 %', '8.30', '12.45', 21000, '13762.50', '49800.00', '36037.50', 'faible', '', 0, 11),
(23, '2026-12-06 14:29:21', '1,00 ha · pluie 380 mm · 20,0 °C · irrigation 0 mm · engrais 100 kg/ha · prix 0 %', '1.38', '1.38', 0, '6250.00', '5532.80', '-717.20', 'élevé', '', 0, 14);

-- --------------------------------------------------------

--
-- Structure de la table `semence`
--

CREATE TABLE `semence` (
  `id_semence` int(11) NOT NULL,
  `nom` varchar(80) NOT NULL,
  `variete` varchar(80) NOT NULL,
  `type_culture` varchar(30) NOT NULL,
  `sols_adaptes` varchar(120) NOT NULL,
  `resistance_secheresse` tinyint(4) NOT NULL,
  `besoins_traitement` varchar(255) NOT NULL DEFAULT '',
  `description` varchar(500) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `semence`
--

INSERT INTO `semence` (`id_semence`, `nom`, `variete`, `type_culture`, `sols_adaptes`, `resistance_secheresse`, `besoins_traitement`, `description`) VALUES
(1, 'Blé dur', 'Karim', 'céréale', 'argileux,limoneux', 3, 'Fongicide contre la septoriose ; désherbage en février.', 'Variété tunisienne productive, pour les plaines du Nord.'),
(2, 'Blé dur', 'Salim', 'céréale', 'argileux,limoneux,calcaire', 4, 'Fongicide si printemps humide.', 'Plus tolérante à la sécheresse que Karim.'),
(3, 'Orge', 'Rihane', 'céréale', 'calcaire,sableux,limoneux', 5, 'Peu de traitements ; désherbage précoce.', 'Très rustique, adaptée aux zones semi-arides.'),
(4, 'Tomate', 'Rio Grande', 'légume', 'limoneux,humifère,sableux', 2, 'Traitement contre le mildiou et la mineuse (Tuta absoluta).', 'Tomate de plein champ pour la transformation.'),
(5, 'Piment', 'Baklouti', 'légume', 'limoneux,humifère', 2, 'Surveillance des pucerons ; fongicide si humidité.', 'Piment doux du Sahel.'),
(6, 'Pomme de terre', 'Spunta', 'légume', 'sableux,limoneux', 2, 'Traitement anti-mildiou, buttage.', 'Plants certifiés importés, cycle court.'),
(7, 'Luzerne', 'Gabès', 'fourrage', 'calcaire,limoneux,sableux', 4, 'Aucun traitement chimique en général.', 'Fourrage pérenne, plusieurs coupes par an.'),
(8, 'Pois chiche', 'Béja 1', 'légumineuse', 'argileux,calcaire', 4, 'Fongicide contre l\'anthracnose.', 'Légumineuse qui enrichit le sol en azote.');

-- --------------------------------------------------------

--
-- Structure de la table `simulation`
--

CREATE TABLE `simulation` (
  `id_simulation` int(11) NOT NULL,
  `nom` varchar(80) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `superficie` decimal(10,2) NOT NULL,
  `pluie_mm` int(11) NOT NULL,
  `temperature` decimal(4,1) NOT NULL,
  `irrigation_mm` int(11) NOT NULL,
  `engrais_kg_ha` int(11) NOT NULL,
  `variation_prix` int(11) NOT NULL DEFAULT 0,
  `id_parcelle` int(11) NOT NULL,
  `id_culture` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `simulation`
--

INSERT INTO `simulation` (`id_simulation`, `nom`, `date_creation`, `superficie`, `pluie_mm`, `temperature`, `irrigation_mm`, `engrais_kg_ha`, `variation_prix`, `id_parcelle`, `id_culture`) VALUES
(1, 'Pomme de terre irriguée', '2026-11-20 09:15:00', '3.00', 380, '20.0', 250, 180, 0, 1, 7),
(2, 'Pomme de terre en sec', '2026-11-20 09:40:00', '3.00', 180, '24.0', 0, 100, 15, 1, 7),
(3, 'Essai blé dur', '2026-11-22 16:05:00', '4.00', 380, '20.0', 80, 120, 0, 1, 1),
(4, 'Oliviers en année sèche', '2026-11-25 10:30:00', '7.00', 180, '24.0', 150, 60, 15, 4, 3),
(5, 'Oliveraie saison normale', '2026-11-25 10:50:00', '18.00', 380, '20.0', 100, 50, 0, 3, 3),
(6, 'Blé après un hiver pluvieux', '2026-11-28 14:00:00', '10.00', 600, '18.0', 0, 150, -10, 5, 1),
(7, 'Tomate sous canicule', '2026-12-01 08:20:00', '1.50', 120, '31.0', 400, 200, 20, 6, 5),
(8, 'testte', '2026-12-06 13:19:20', '2.00', 120, '31.0', 0, 100, 20, 12, 8),
(9, 'tomateeeeeee', '2026-12-06 13:22:26', '1.00', 380, '20.0', 0, 100, 0, 12, 8),
(11, 'Palmiers Deglet Nour à Tozeur', '2026-12-06 13:59:15', '1.50', 100, '32.0', 1400, 150, 0, 13, 10),
(14, 'teset touzeer', '2026-12-06 14:29:21', '1.00', 380, '20.0', 0, 100, 0, 13, 10);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_utilisateur` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `telephone` varchar(20) NOT NULL DEFAULT '',
  `role` enum('admin','agriculteur') NOT NULL DEFAULT 'agriculteur',
  `date_inscription` datetime NOT NULL DEFAULT current_timestamp(),
  `doit_changer_mdp` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_utilisateur`, `nom`, `prenom`, `email`, `mot_de_passe`, `telephone`, `role`, `date_inscription`, `doit_changer_mdp`) VALUES
(1, 'Administrateur', 'AgriTwin', 'admin@agritwin.tn', '$2y$12$xP.AK4BEXhAEYyAMmnv3FufCjt1C/inS2n20BXb1IgywvcEkUXQMS', '', 'admin', '2026-12-05 14:20:47', 0),
(2, 'Ben Ali', 'Ahmed', 'ahmed@email.com', '$2y$10$GUYuMvYchDV4xKy.lrKR5uyZ3R6U9rRN/Pwj2DcdavW9j7b2KYunK', '20123456', 'agriculteur', '2026-12-05 14:20:47', 0),
(3, 'aaaaaa', 'Salma', 'salma@email.com', '$2y$12$xP.AK4BEXhAEYyAMmnv3FufCjt1C/inS2n20BXb1IgywvcEkUXQMS', '98123456', 'agriculteur', '2026-12-05 14:20:47', 0),
(4, 'ferjeni', 'mariem', 'ferjenim16@gmail.com', '$2y$10$wT13bq98VHPqFXSAB6gAl.UQfzdbFiUeHP3XYpButsfuPi4mGroEu', '52512301', 'agriculteur', '2026-12-05 15:34:43', 0),
(5, 'bargaoui', 'chahed', 'chahd.bargaoui@esprit.tn', '$2y$10$G6/ejq4nSHLMbESyjSkKReYe86bI7f0YYlyVXKEvOSYemUfnoiLQK', '', 'agriculteur', '2026-12-06 12:46:32', 0);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `action_agricole`
--
ALTER TABLE `action_agricole`
  ADD PRIMARY KEY (`id_action`),
  ADD KEY `fk_action_observation` (`id_observation`);

--
-- Index pour la table `categorie_conseil`
--
ALTER TABLE `categorie_conseil`
  ADD PRIMARY KEY (`id_categorie_conseil`),
  ADD UNIQUE KEY `uq_categorie_conseil_nom` (`nom`);

--
-- Index pour la table `categorie_culture`
--
ALTER TABLE `categorie_culture`
  ADD PRIMARY KEY (`id_categorie`),
  ADD UNIQUE KEY `nom_categorie` (`nom_categorie`);

--
-- Index pour la table `conseil_agricole`
--
ALTER TABLE `conseil_agricole`
  ADD PRIMARY KEY (`id_conseil`),
  ADD UNIQUE KEY `uq_conseil_titre` (`titre`),
  ADD KEY `fk_conseil_categorie` (`id_categorie_conseil`),
  ADD KEY `fk_conseil_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `culture`
--
ALTER TABLE `culture`
  ADD PRIMARY KEY (`id_culture`),
  ADD UNIQUE KEY `uq_culture` (`nom`,`variete`),
  ADD KEY `fk_culture_categorie` (`id_categorie`);

--
-- Index pour la table `exploitation`
--
ALTER TABLE `exploitation`
  ADD PRIMARY KEY (`id_exploitation`),
  ADD KEY `fk_exploitation_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `intervention`
--
ALTER TABLE `intervention`
  ADD PRIMARY KEY (`id_intervention`),
  ADD UNIQUE KEY `uq_intervention` (`id_parcelle`,`type_intervention`,`date_intervention`);

--
-- Index pour la table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id_notification`),
  ADD KEY `fk_notification_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `observation`
--
ALTER TABLE `observation`
  ADD PRIMARY KEY (`id_observation`),
  ADD KEY `fk_observation_parcelle` (`id_parcelle`);

--
-- Index pour la table `parcelle`
--
ALTER TABLE `parcelle`
  ADD PRIMARY KEY (`id_parcelle`),
  ADD UNIQUE KEY `uq_parcelle_nom` (`id_exploitation`,`nom`);

--
-- Index pour la table `plantation`
--
ALTER TABLE `plantation`
  ADD PRIMARY KEY (`id_plantation`),
  ADD KEY `fk_plantation_parcelle` (`id_parcelle`),
  ADD KEY `fk_plantation_culture` (`id_culture`);

--
-- Index pour la table `recommandation_semence`
--
ALTER TABLE `recommandation_semence`
  ADD PRIMARY KEY (`id_recommandation`),
  ADD UNIQUE KEY `uq_recommandation` (`id_parcelle`,`id_semence`),
  ADD KEY `fk_recommandation_semence` (`id_semence`);

--
-- Index pour la table `resultat_simulation`
--
ALTER TABLE `resultat_simulation`
  ADD PRIMARY KEY (`id_resultat`),
  ADD KEY `fk_resultat_simulation` (`id_simulation`);

--
-- Index pour la table `semence`
--
ALTER TABLE `semence`
  ADD PRIMARY KEY (`id_semence`),
  ADD UNIQUE KEY `uq_semence` (`nom`,`variete`);

--
-- Index pour la table `simulation`
--
ALTER TABLE `simulation`
  ADD PRIMARY KEY (`id_simulation`),
  ADD UNIQUE KEY `uq_simulation` (`id_parcelle`,`nom`),
  ADD KEY `fk_simulation_culture` (`id_culture`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_utilisateur`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `action_agricole`
--
ALTER TABLE `action_agricole`
  MODIFY `id_action` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `categorie_conseil`
--
ALTER TABLE `categorie_conseil`
  MODIFY `id_categorie_conseil` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `categorie_culture`
--
ALTER TABLE `categorie_culture`
  MODIFY `id_categorie` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `conseil_agricole`
--
ALTER TABLE `conseil_agricole`
  MODIFY `id_conseil` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `culture`
--
ALTER TABLE `culture`
  MODIFY `id_culture` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT pour la table `exploitation`
--
ALTER TABLE `exploitation`
  MODIFY `id_exploitation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `intervention`
--
ALTER TABLE `intervention`
  MODIFY `id_intervention` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT pour la table `notification`
--
ALTER TABLE `notification`
  MODIFY `id_notification` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT pour la table `observation`
--
ALTER TABLE `observation`
  MODIFY `id_observation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `parcelle`
--
ALTER TABLE `parcelle`
  MODIFY `id_parcelle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT pour la table `plantation`
--
ALTER TABLE `plantation`
  MODIFY `id_plantation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `recommandation_semence`
--
ALTER TABLE `recommandation_semence`
  MODIFY `id_recommandation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `resultat_simulation`
--
ALTER TABLE `resultat_simulation`
  MODIFY `id_resultat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `semence`
--
ALTER TABLE `semence`
  MODIFY `id_semence` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `simulation`
--
ALTER TABLE `simulation`
  MODIFY `id_simulation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `action_agricole`
--
ALTER TABLE `action_agricole`
  ADD CONSTRAINT `fk_action_observation` FOREIGN KEY (`id_observation`) REFERENCES `observation` (`id_observation`) ON DELETE CASCADE;

--
-- Contraintes pour la table `conseil_agricole`
--
ALTER TABLE `conseil_agricole`
  ADD CONSTRAINT `fk_conseil_categorie` FOREIGN KEY (`id_categorie_conseil`) REFERENCES `categorie_conseil` (`id_categorie_conseil`),
  ADD CONSTRAINT `fk_conseil_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `culture`
--
ALTER TABLE `culture`
  ADD CONSTRAINT `fk_culture_categorie` FOREIGN KEY (`id_categorie`) REFERENCES `categorie_culture` (`id_categorie`);

--
-- Contraintes pour la table `exploitation`
--
ALTER TABLE `exploitation`
  ADD CONSTRAINT `fk_exploitation_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `intervention`
--
ALTER TABLE `intervention`
  ADD CONSTRAINT `fk_intervention_parcelle` FOREIGN KEY (`id_parcelle`) REFERENCES `parcelle` (`id_parcelle`) ON DELETE CASCADE;

--
-- Contraintes pour la table `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `fk_notification_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `observation`
--
ALTER TABLE `observation`
  ADD CONSTRAINT `fk_observation_parcelle` FOREIGN KEY (`id_parcelle`) REFERENCES `parcelle` (`id_parcelle`) ON DELETE CASCADE;

--
-- Contraintes pour la table `parcelle`
--
ALTER TABLE `parcelle`
  ADD CONSTRAINT `fk_parcelle_exploitation` FOREIGN KEY (`id_exploitation`) REFERENCES `exploitation` (`id_exploitation`) ON DELETE CASCADE;

--
-- Contraintes pour la table `plantation`
--
ALTER TABLE `plantation`
  ADD CONSTRAINT `fk_plantation_culture` FOREIGN KEY (`id_culture`) REFERENCES `culture` (`id_culture`),
  ADD CONSTRAINT `fk_plantation_parcelle` FOREIGN KEY (`id_parcelle`) REFERENCES `parcelle` (`id_parcelle`) ON DELETE CASCADE;

--
-- Contraintes pour la table `recommandation_semence`
--
ALTER TABLE `recommandation_semence`
  ADD CONSTRAINT `fk_recommandation_parcelle` FOREIGN KEY (`id_parcelle`) REFERENCES `parcelle` (`id_parcelle`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_recommandation_semence` FOREIGN KEY (`id_semence`) REFERENCES `semence` (`id_semence`);

--
-- Contraintes pour la table `resultat_simulation`
--
ALTER TABLE `resultat_simulation`
  ADD CONSTRAINT `fk_resultat_simulation` FOREIGN KEY (`id_simulation`) REFERENCES `simulation` (`id_simulation`) ON DELETE CASCADE;

--
-- Contraintes pour la table `simulation`
--
ALTER TABLE `simulation`
  ADD CONSTRAINT `fk_simulation_culture` FOREIGN KEY (`id_culture`) REFERENCES `culture` (`id_culture`),
  ADD CONSTRAINT `fk_simulation_parcelle` FOREIGN KEY (`id_parcelle`) REFERENCES `parcelle` (`id_parcelle`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
