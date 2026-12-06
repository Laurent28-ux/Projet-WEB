-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : dim. 06 déc. 2026 à 19:46
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `clickgo`
--

-- --------------------------------------------------------

--
-- Structure de la table `activite`
--

CREATE TABLE `activite` (
  `idprestation` varchar(50) NOT NULL,
  `categorie` varchar(50) NOT NULL,
  `lieu` varchar(100) NOT NULL,
  `duree` time NOT NULL,
  `creneau` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `activite`
--

INSERT INTO `activite` (`idprestation`, `categorie`, `lieu`, `duree`, `creneau`) VALUES
('P002', 'Culture', 'Tokyo', '02:00:00', '2026-12-12 14:00:00');

-- --------------------------------------------------------

--
-- Structure de la table `avis`
--

CREATE TABLE `avis` (
  `idavis` int(11) NOT NULL,
  `idutilisateur` varchar(50) NOT NULL,
  `iddestination` varchar(50) NOT NULL,
  `idprestation` varchar(50) DEFAULT NULL,
  `note` tinyint(3) UNSIGNED NOT NULL,
  `titre` varchar(150) DEFAULT NULL,
  `commentaire` text NOT NULL,
  `statut` enum('en_attente','publie','masque') NOT NULL DEFAULT 'en_attente',
  `date_avis` datetime NOT NULL DEFAULT current_timestamp(),
  `reponse` text DEFAULT NULL,
  `date_reponse` datetime DEFAULT NULL
) ;

--
-- Déchargement des données de la table `avis`
--

INSERT INTO `avis` (`idavis`, `idutilisateur`, `iddestination`, `idprestation`, `note`, `titre`, `commentaire`, `statut`, `date_avis`, `reponse`, `date_reponse`) VALUES
(1, 'C001', 'D001', NULL, 5, 'Séjour parfait', 'Paris était magnifique, l\'organisation irréprochable. Je recommande sans hésiter !', 'masque', '2026-11-10 14:20:00', 'Merci Jean pour ce retour ! Au plaisir de vous revoir.', '2026-12-06 19:45:09'),
(2, 'C002', 'D002', NULL, 4, 'Très beau voyage', 'Tokyo est une ville incroyable. Seul regret : le programme était un peu chargé.', 'masque', '2026-11-18 18:05:00', NULL, NULL),
(3, 'C003', 'D004', NULL, 2, 'Décevant', 'Le week-end à Barcelone ne correspondait pas à la description. Beaucoup d\'attente et peu de temps libre.', 'en_attente', '2026-12-01 10:30:00', NULL, NULL),
(4, 'C001', 'D004', NULL, 1, 'À éviter', 'Très mauvaise expérience, je n\'ai jamais été remboursé de ma réservation annulée.', 'en_attente', '2026-12-03 21:15:00', NULL, NULL),
(5, 'C002', 'D001', NULL, 3, 'Correct', 'Rien d\'exceptionnel mais rien à redire non plus.', 'masque', '2026-11-22 08:45:00', NULL, NULL),
(6, 'C002', 'D001', 'P004', 5, 'Hôtel au top', 'Chambre propre et spacieuse, personnel très accueillant. Petit-déjeuner délicieux.', 'publie', '2026-11-25 12:00:00', NULL, NULL),
(7, 'C003', 'D002', 'P002', 4, 'Visite passionnante', 'Le guide connaissait très bien son sujet. Un peu court à mon goût.', 'en_attente', '2026-12-04 16:40:00', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `chambre`
--

CREATE TABLE `chambre` (
  `idchambre` varchar(50) NOT NULL,
  `idhotel` varchar(50) NOT NULL,
  `type_chambre` varchar(50) NOT NULL,
  `capacite` int(11) NOT NULL,
  `prix_nuit` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `chambre`
--

INSERT INTO `chambre` (`idchambre`, `idhotel`, `type_chambre`, `capacite`, `prix_nuit`, `description`) VALUES
('CH001', 'H001', 'Simple', 1, 65.00, 'Chambre avec un lit simple'),
('CH002', 'H001', 'Double', 2, 95.00, 'Chambre avec un lit double'),
('CH003', 'H001', 'Familiale', 4, 150.00, 'Chambre familiale spacieuse');

-- --------------------------------------------------------

--
-- Structure de la table `client`
--

CREATE TABLE `client` (
  `idclient` varchar(50) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(50) NOT NULL,
  `telephone` int(9) NOT NULL,
  `motdepasse` varchar(12) NOT NULL,
  `preferences` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `client`
--

INSERT INTO `client` (`idclient`, `nom`, `prenom`, `email`, `telephone`, `motdepasse`, `preferences`) VALUES
('C001', 'Dupont', 'Jean', 'jean@gmail.com', 612345678, 'hash_exemple', 'Voyage'),
('C002', 'Martin', 'Sophie', 'sophie@gmail.com', 623456789, 'hash_exemple', 'Aventure'),
('C003', 'Bernard', 'Lucas', 'lucas@gmail.com', 634567890, 'hash_exemple', 'Detente'),
('C010', 'Dupont', 'Jean', 'jean.dupont@test.com', 612345678, 'test123', 'Voyages en famille');

-- --------------------------------------------------------

--
-- Structure de la table `compagnie`
--

CREATE TABLE `compagnie` (
  `idcompagnie` int(11) NOT NULL,
  `nomcompagnie` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `compagnie`
--

INSERT INTO `compagnie` (`idcompagnie`, `nomcompagnie`) VALUES
(3, 'Air France'),
(4, 'Etihad Airways'),
(1, 'Qatar Airways'),
(2, 'Turkish Airlines');

-- --------------------------------------------------------

--
-- Structure de la table `destination`
--

CREATE TABLE `destination` (
  `iddestination` varchar(50) NOT NULL,
  `description` varchar(50) NOT NULL,
  `categorie` varchar(50) NOT NULL,
  `image` varchar(50) DEFAULT NULL,
  `prix` decimal(10,2) NOT NULL DEFAULT 0.00,
  `nomdestination` varchar(150) NOT NULL,
  `statut` enum('active','brouillon') DEFAULT NULL,
  `idville` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `destination`
--

INSERT INTO `destination` (`iddestination`, `description`, `categorie`, `image`, `prix`, `nomdestination`, `statut`, `idville`) VALUES
('D001', 'Ville de lumiere', 'Culture', '../../../public/img/paris.jpg', 290.00, 'Paris city trip', 'active', 1),
('D002', 'Capitale japonaise', 'Culture', '../../../public/img/tokyo.jpg', 1200.00, 'Tokyo express', 'active', 2),
('D003', 'Ville touristique', 'Luxe', '../../../public/img/dubai.jpg', 659.00, 'Séjour à Dubai', 'brouillon', 3),
('D004', 'Ville mediterraneenne', 'Plage', '../../../public/img/barcelone.jpg', 230.00, 'Week-end à Barcelone ', 'brouillon', 4),
('D005', 'Entre océan, marchés colorés et culture vivante', 'Culture', '../../../public/img/dakar.jpg', 540.00, 'Séjour à Dakar', 'active', 26),
('D006', 'Gratte-ciel, désert et shopping de luxe', 'Luxe', '../../../public/img/dubai.jpg', 890.00, 'Escapade à Dubaï', 'active', 3),
('D007', 'Histoire antique, places animées et cuisine italie', 'Culture', '../../../public/img/rome.jpg', 420.00, 'Week-end à Rome', 'active', 12),
('D008', 'Médina, souks et jardins', 'Détente', '../../../public/img/marrakech.jpg', 380.00, 'Riad à Marrakech', 'active', 34),
('D009', 'La ville qui ne dort jamais', 'Aventure', '../../../public/img/newyork.jpg', 1100.00, 'New York express', 'active', 42),
('D010', 'Temples dorés, street food et marchés flottants', 'Aventure', '../../../public/img/bangkok.jpg', 780.00, 'Bangkok et temples', 'active', 23),
('D011', 'Collines, azulejos et pastéis de nata', 'Culture', '../../../public/img/lisbonne.jpg', 350.00, 'Lisbonne en tramway', 'active', 15),
('D012', 'Table Mountain, vignobles et pingouins', 'Aventure', '../../../public/img/lecap.jpg', 1250.00, 'Safari au Cap', 'active', 38),
('D013', 'Plages mythiques, Pain de Sucre et samba', 'Plage', '../../../public/img/rio.jpg', 1050.00, 'Rio et ses plages', 'active', 45),
('D014', 'Villages blancs et couchers de soleil sur la calde', 'Luxe', '../../../public/img/santorin.jpg', 720.00, 'Santorin romantique', 'active', 18),
('D015', 'Musées, pubs et marchés', 'Culture', '../../../public/img/londres.jpg', 310.00, 'City trip à Londres', 'active', 19),
('D016', 'Canaux, gondoles et palais', 'Détente', '../../../public/img/venise.jpg', 460.00, 'Venise secrète', 'brouillon', 13),
('D017', 'Temples, geishas et jardins zen', 'Culture', '../../../public/img/kyoto.jpg', 1350.00, 'Kyoto traditionnel', 'active', 21),
('D018', 'Pyramides de Gizeh et musée égyptien', 'Aventure', '../../../public/img/lecaire.jpg', 620.00, 'Le Caire et pyramides', 'active', 36),
('D019', 'Plages, Art déco et vie nocturne', 'Plage', '../../../public/img/miami.jpg', 980.00, 'Miami Beach', 'brouillon', 43),
('D020', 'Plages de sable fin et cascades de la Lobé', 'Plage', '../../../public/img/kribi.jpg', 290.00, 'Détente à Kribi', 'active', 33),
('D021', 'Plages turquoise et îles paradisiaques', 'Plage', '../../../public/img/phuket.jpg', 690.00, 'Phuket paradisiaque', 'active', 24),
('D022', 'Quartiers animés, festivals et gastronomie', 'Culture', '../../../public/img/montreal.jpg', 640.00, 'Montréal et ses festivals', 'active', 40);

-- --------------------------------------------------------

--
-- Structure de la table `document`
--

CREATE TABLE `document` (
  `iddocument` varchar(50) NOT NULL,
  `typedocument` varchar(50) NOT NULL,
  `dategeneration` date NOT NULL,
  `fichier` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `document`
--

INSERT INTO `document` (`iddocument`, `typedocument`, `dategeneration`, `fichier`) VALUES
('DOC001', 'Facture', '2026-11-05', 'facture001.pdf'),
('DOC002', 'Billet', '2026-11-05', 'billet002.pdf'),
('DOC003', 'Facture', '2026-12-06', 'facture003.pdf'),
('DOC004', 'Billet', '2026-12-06', 'billet004.pdf'),
('DOC005', 'Facture', '2026-12-06', 'facture005.pdf'),
('DOC006', 'Billet', '2026-12-06', 'billet006.pdf'),
('DOC007', 'Facture', '2026-12-06', 'facture007.pdf'),
('DOC008', 'Billet', '2026-12-06', 'billet008.pdf'),
('DOC009', 'Facture', '2026-12-06', 'facture009.pdf'),
('DOC010', 'Billet', '2026-12-06', 'billet010.pdf'),
('DOC011', 'Facture', '2026-12-06', 'facture011.pdf'),
('DOC012', 'Billet', '2026-12-06', 'billet012.pdf');

-- --------------------------------------------------------

--
-- Structure de la table `hebergement`
--

CREATE TABLE `hebergement` (
  `idprestation` varchar(50) NOT NULL,
  `nom_etablissement` varchar(100) NOT NULL,
  `etoiles` decimal(2,1) DEFAULT NULL,
  `statut` enum('Disponible','Indisponible') DEFAULT NULL,
  `prix` float DEFAULT NULL,
  `idville` int(11) DEFAULT NULL,
  `image` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `hebergement`
--

INSERT INTO `hebergement` (`idprestation`, `nom_etablissement`, `etoiles`, `statut`, `prix`, `idville`, `image`) VALUES
('P004', 'L\'aura', 4.8, 'Disponible', 120, 4, '../../../public/img/h1.jpg');

-- --------------------------------------------------------

--
-- Structure de la table `hotel`
--

CREATE TABLE `hotel` (
  `idhotel` varchar(50) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `adresse` varchar(255) NOT NULL,
  `nombre_etoiles` decimal(2,1) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `iddestination` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `hotel`
--

INSERT INTO `hotel` (`idhotel`, `nom`, `adresse`, `nombre_etoiles`, `description`, `iddestination`) VALUES
('H001', 'Hotel Paris Central', '10 rue de Paris', 4.0, 'Hotel proche du centre', 'D001');

-- --------------------------------------------------------

--
-- Structure de la table `media_destination`
--

CREATE TABLE `media_destination` (
  `idmedia` int(11) NOT NULL,
  `iddestination` varchar(50) NOT NULL,
  `chemin` varchar(255) NOT NULL,
  `type` enum('image','video') NOT NULL DEFAULT 'image',
  `estprincipale` tinyint(1) NOT NULL DEFAULT 0,
  `ordre` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `media_destination`
--

INSERT INTO `media_destination` (`idmedia`, `iddestination`, `chemin`, `type`, `estprincipale`, `ordre`) VALUES
(1, 'D001', '../../../public/img/paris.jpg', 'image', 1, 0),
(2, 'D002', '../../../public/img/tokyo.jpg', 'image', 1, 0),
(3, 'D003', '../../../public/img/dubai.jpg', 'image', 1, 0),
(4, 'D004', '../../../public/img/barcelone.jpg', 'image', 1, 0),
(5, 'D005', '../../../public/img/dakar.jpg', 'image', 1, 0),
(6, 'D006', '../../../public/img/dubai.jpg', 'image', 1, 0),
(7, 'D007', '../../../public/img/rome.jpg', 'image', 1, 0),
(8, 'D008', '../../../public/img/marrakech.jpg', 'image', 1, 0),
(9, 'D009', '../../../public/img/newyork.jpg', 'image', 1, 0),
(10, 'D010', '../../../public/img/bangkok.jpg', 'image', 1, 0),
(11, 'D011', '../../../public/img/lisbonne.jpg', 'image', 1, 0),
(12, 'D012', '../../../public/img/lecap.jpg', 'image', 1, 0),
(13, 'D013', '../../../public/img/rio.jpg', 'image', 1, 0),
(14, 'D014', '../../../public/img/santorin.jpg', 'image', 1, 0),
(15, 'D015', '../../../public/img/londres.jpg', 'image', 1, 0),
(16, 'D016', '../../../public/img/venise.jpg', 'image', 1, 0),
(17, 'D017', '../../../public/img/kyoto.jpg', 'image', 1, 0),
(18, 'D018', '../../../public/img/lecaire.jpg', 'image', 1, 0),
(19, 'D019', '../../../public/img/miami.jpg', 'image', 1, 0),
(20, 'D020', '../../../public/img/kribi.jpg', 'image', 1, 0),
(21, 'D021', '../../../public/img/phuket.jpg', 'image', 1, 0),
(22, 'D022', '../../../public/img/montreal.jpg', 'image', 1, 0),
(32, 'D001', '../../../public/img/3a2bdec4a4c1ddee.jpg', 'image', 0, 1),
(33, 'D001', '../../../public/video/3e06ced086493076.mp4', 'video', 0, 2);

-- --------------------------------------------------------

--
-- Structure de la table `media_prestation`
--

CREATE TABLE `media_prestation` (
  `idmedia` int(11) NOT NULL,
  `idprestation` varchar(50) NOT NULL,
  `chemin` varchar(255) NOT NULL,
  `type` enum('image','video') NOT NULL DEFAULT 'image',
  `estprincipale` tinyint(1) NOT NULL DEFAULT 0,
  `ordre` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `media_prestation`
--

INSERT INTO `media_prestation` (`idmedia`, `idprestation`, `chemin`, `type`, `estprincipale`, `ordre`) VALUES
(1, 'P004', '../../../public/img/h1.jpg', 'image', 1, 0),
(2, 'P011', '../../../public/img/21dea2fe2cbd6cf1.jpg', 'image', 1, 0),
(3, 'P002', '../../../public/img/ed1692aa105f8385.jpg', 'image', 1, 0);

-- --------------------------------------------------------

--
-- Structure de la table `paiement`
--

CREATE TABLE `paiement` (
  `idpaiement` varchar(50) NOT NULL,
  `date_paiement` datetime NOT NULL,
  `montant` double NOT NULL,
  `statut` varchar(50) NOT NULL,
  `reference_paiement` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `paiement`
--

INSERT INTO `paiement` (`idpaiement`, `date_paiement`, `montant`, `statut`, `reference_paiement`) VALUES
('PA001', '2026-11-05 17:46:31', 850, 'Paye', 'REF001'),
('PA002', '2026-11-05 17:46:31', 450, 'En attente', 'REF002');

-- --------------------------------------------------------

--
-- Structure de la table `pays`
--

CREATE TABLE `pays` (
  `idpays` int(11) NOT NULL,
  `nompays` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `pays`
--

INSERT INTO `pays` (`idpays`, `nompays`) VALUES
(18, 'Afrique du Sud'),
(21, 'Brésil'),
(15, 'Cameroun'),
(19, 'Canada'),
(14, 'Côte d\'Ivoire'),
(17, 'Égypte'),
(3, 'Emirats arabes unis'),
(4, 'Espagne'),
(20, 'États-Unis'),
(1, 'France'),
(10, 'Grèce'),
(8, 'Italie'),
(2, 'Japon'),
(16, 'Maroc'),
(9, 'Portugal'),
(11, 'Royaume-Uni'),
(13, 'Sénégal'),
(12, 'Thaïlande');

-- --------------------------------------------------------

--
-- Structure de la table `prestation`
--

CREATE TABLE `prestation` (
  `idprestation` varchar(50) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `prix` decimal(10,2) NOT NULL,
  `disponibilite` tinyint(1) NOT NULL DEFAULT 1,
  `typeprestation` varchar(50) NOT NULL,
  `iddestination` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `prestation`
--

INSERT INTO `prestation` (`idprestation`, `nom`, `description`, `prix`, `disponibilite`, `typeprestation`, `iddestination`) VALUES
('P002', 'Visite de Tokyo', 'Visite guidee', 80.00, 1, 'Activite', 'D002'),
('P003', 'Voyage Dubai', 'Sejour tout compris', 1500.00, 1, 'Voyage', 'D003'),
('P004', 'Location chambre', 'Chambre double', 120.00, 1, 'Hebergement', 'D001'),
('P006', 'Vol Abidjan - Bangkok', 'Vol international aller simple', 950.00, 1, 'Vol', 'D003'),
('P007', 'Vol Athènes - Barcelone', 'Vol direct aller simple', 180.00, 1, 'Vol', 'D001'),
('P008', 'Vol Barcelone - Abidjan', 'Vol international aller simple', 720.00, 1, 'Vol', 'D002'),
('P009', 'Vol Abu Dabi - Athènes', 'Vol international aller simple', 430.00, 1, 'Vol', 'D003'),
('P010', 'Vol BT 237', NULL, 1500.00, 1, 'Vol', 'D004'),
('P011', 'Visite au bord de mer', 'Allons s\'amuser', 120.00, 1, 'Voyage', 'D020');

-- --------------------------------------------------------

--
-- Structure de la table `reservation`
--

CREATE TABLE `reservation` (
  `idreservation` varchar(50) NOT NULL,
  `datereservation` datetime NOT NULL,
  `statut` varchar(50) NOT NULL,
  `montant_total` double NOT NULL,
  `idclient` varchar(50) NOT NULL,
  `idpaiement` varchar(50) NOT NULL,
  `iddocument` varchar(50) NOT NULL,
  `iddestination` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `reservation`
--

INSERT INTO `reservation` (`idreservation`, `datereservation`, `statut`, `montant_total`, `idclient`, `idpaiement`, `iddocument`, `iddestination`) VALUES
('R001', '2026-11-05 17:46:31', 'Confirmee', 850, 'C001', 'PA001', 'DOC001', 'D001'),
('R002', '2026-11-05 17:46:31', 'En attente', 450, 'C002', 'PA002', 'DOC002', 'D004');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `idutilisateur` varchar(50) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `motdepasse` varchar(255) NOT NULL,
  `role` enum('client','admin') NOT NULL DEFAULT 'client',
  `statut` enum('actif','en_attente','suspendu') NOT NULL DEFAULT 'actif',
  `preferences` varchar(255) DEFAULT NULL,
  `date_inscription` datetime NOT NULL DEFAULT current_timestamp(),
  `derniere_connexion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`idutilisateur`, `nom`, `prenom`, `email`, `telephone`, `motdepasse`, `role`, `statut`, `preferences`, `date_inscription`, `derniere_connexion`) VALUES
('C001', 'Dupont', 'Jean', 'jean@gmail.com', '612345678', 'hash_exemple', 'client', 'actif', 'Voyage', '2026-12-06 18:41:52', NULL),
('C002', 'Martin', 'Sophie', 'sophie@gmail.com', '623456789', 'hash_exemple', 'client', 'actif', 'Aventure', '2026-12-06 18:41:52', NULL),
('C003', 'Bernard', 'Lucas', 'lucas@gmail.com', '634567890', 'hash_exemple', 'client', 'actif', 'Detente', '2026-12-06 18:41:52', NULL),
('C010', 'Dupont', 'Jean', 'jean.dupont@test.com', '612345678', 'test123', 'client', 'actif', 'Voyages en famille', '2026-12-06 18:41:52', NULL),
('U001', 'Admin', 'Principal', 'admin@clickandgo.test', NULL, '$2y$10$ucW7sn270hoQjgjTUMX3Putx9gzFsQpm7GsiveGb4mVLUafRTLwVa', 'admin', 'actif', NULL, '2026-12-06 18:44:39', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `ville`
--

CREATE TABLE `ville` (
  `idville` int(11) NOT NULL,
  `nomville` varchar(100) NOT NULL,
  `idpays` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `ville`
--

INSERT INTO `ville` (`idville`, `nomville`, `idpays`) VALUES
(28, 'Abidjan', 14),
(25, 'Abou Dabi', 3),
(30, 'Assinie', 14),
(17, 'Athènes', 10),
(23, 'Bangkok', 12),
(4, 'Barcelone', 4),
(35, 'Casablanca', 16),
(26, 'Dakar', 13),
(31, 'Douala', 15),
(3, 'Dubai', 3),
(20, 'Édimbourg', 11),
(14, 'Florence', 8),
(39, 'Johannesbourg', 18),
(33, 'Kribi', 15),
(21, 'Kyoto', 2),
(36, 'Le Caire', 17),
(38, 'Le Cap', 18),
(15, 'Lisbonne', 9),
(19, 'Londres', 11),
(44, 'Los Angeles', 20),
(37, 'Louxor', 17),
(8, 'Lyon', 1),
(10, 'Madrid', 4),
(34, 'Marrakech', 16),
(43, 'Miami', 20),
(40, 'Montréal', 19),
(42, 'New York', 20),
(9, 'Nice', 1),
(22, 'Osaka', 2),
(1, 'Paris', 1),
(24, 'Phuket', 12),
(16, 'Porto', 9),
(45, 'Rio de Janeiro', 21),
(12, 'Rome', 8),
(27, 'Saint-Louis', 13),
(18, 'Santorin', 10),
(46, 'São Paulo', 21),
(11, 'Séville', 4),
(2, 'Tokyo', 2),
(41, 'Toronto', 19),
(13, 'Venise', 8),
(29, 'Yamoussoukro', 14),
(32, 'Yaoundé', 15);

-- --------------------------------------------------------

--
-- Structure de la table `vol`
--

CREATE TABLE `vol` (
  `idprestation` varchar(50) NOT NULL,
  `classe` varchar(50) NOT NULL,
  `heure_depart` time DEFAULT NULL,
  `heure_arrivee` time DEFAULT NULL,
  `date_arrivee` date DEFAULT NULL,
  `date_depart` date DEFAULT NULL,
  `place` int(11) DEFAULT NULL,
  `statut` enum('Disponible','Annulé') DEFAULT NULL,
  `numero` varchar(50) DEFAULT NULL,
  `idville_depart` int(11) NOT NULL,
  `idville_arrivee` int(11) NOT NULL,
  `idcompagnie` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `vol`
--

INSERT INTO `vol` (`idprestation`, `classe`, `heure_depart`, `heure_arrivee`, `date_arrivee`, `date_depart`, `place`, `statut`, `numero`, `idville_depart`, `idville_arrivee`, `idcompagnie`) VALUES
('P006', 'Affaires', '09:15:00', '17:20:00', '2027-01-16', '2027-01-16', 45, 'Disponible', 'QR 040', 28, 23, 1),
('P007', 'Economique', '11:00:00', '15:30:00', '2027-01-18', '2027-01-18', 120, 'Disponible', 'TK 1808', 17, 4, 2),
('P008', 'Economique', '10:20:00', '13:15:00', '2027-01-19', '2027-01-19', 90, 'Disponible', 'AF 006', 4, 28, 3),
('P009', 'Economique', '07:45:00', '12:15:00', '2027-01-20', '2027-01-20', 95, 'Disponible', 'EY 101', 25, 17, 4),
('P010', 'Affaires', '13:20:00', '10:21:00', '2026-12-03', '2026-12-02', 237, 'Disponible', 'BT 237', 1, 31, 3);

-- --------------------------------------------------------

--
-- Structure de la table `voyage`
--

CREATE TABLE `voyage` (
  `idprestation` varchar(50) NOT NULL,
  `date_depart` datetime NOT NULL,
  `date_retour` datetime NOT NULL,
  `nombre_voyageurs` int(11) NOT NULL,
  `programme` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `voyage`
--

INSERT INTO `voyage` (`idprestation`, `date_depart`, `date_retour`, `nombre_voyageurs`, `programme`) VALUES
('P011', '2026-12-05 00:00:00', '2026-12-06 00:00:00', 45, 'Jour 1 : Visite\r\nJour 2 : Barbecue');

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_activite`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_activite` (
`idprestation` varchar(50)
,`nom` varchar(100)
,`description` text
,`prix` decimal(10,2)
,`disponibilite` tinyint(1)
,`iddestination` varchar(50)
,`nomdestination` varchar(150)
,`categorie` varchar(50)
,`lieu` varchar(100)
,`duree` time
,`creneau` datetime
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_avis`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_avis` (
`idavis` int(11)
,`idutilisateur` varchar(50)
,`prenom` varchar(100)
,`nom` varchar(100)
,`email` varchar(150)
,`iddestination` varchar(50)
,`nomdestination` varchar(150)
,`nomville` varchar(100)
,`nompays` varchar(100)
,`idprestation` varchar(50)
,`nomprestation` varchar(100)
,`typeprestation` varchar(50)
,`note` tinyint(3) unsigned
,`titre` varchar(150)
,`commentaire` text
,`statut` enum('en_attente','publie','masque')
,`date_avis` datetime
,`reponse` text
,`date_reponse` datetime
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_destinations`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_destinations` (
`iddestination` varchar(50)
,`description` varchar(50)
,`categorie` varchar(50)
,`image` varchar(50)
,`prix` decimal(10,2)
,`nomdestination` varchar(150)
,`statut` enum('active','brouillon')
,`idville` int(11)
,`nomville` varchar(100)
,`nompays` varchar(100)
,`nbreservations` bigint(21)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_hebergement`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_hebergement` (
`idprestation` varchar(50)
,`nom_etablissement` varchar(100)
,`etoiles` decimal(2,1)
,`prix` float
,`statut` enum('Disponible','Indisponible')
,`image` varchar(50)
,`ville` varchar(100)
,`pays` varchar(100)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_rapport_reservations`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_rapport_reservations` (
`idreservation` varchar(50)
,`datereservation` datetime
,`jour` date
,`montant_total` double
,`statut_brut` varchar(50)
,`statut_normalise` varchar(9)
,`idclient` varchar(50)
,`nom` varchar(50)
,`prenom` varchar(50)
,`email` varchar(50)
,`iddestination` varchar(50)
,`nomdestination` varchar(150)
,`categorie` varchar(50)
,`nomville` varchar(100)
,`nompays` varchar(100)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_reservation`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_reservation` (
`idreservation` varchar(50)
,`datereservation` datetime
,`statut` varchar(50)
,`montant_total` double
,`idclient` varchar(50)
,`nom` varchar(50)
,`prenom` varchar(50)
,`email` varchar(50)
,`iddestination` varchar(50)
,`nomdestination` varchar(150)
,`ville` varchar(100)
,`pays` varchar(100)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_statistiques`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_statistiques` (
`totalreservation` bigint(21)
,`totalclient` bigint(21)
,`totaldestination` bigint(21)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_villes`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_villes` (
`idville` int(11)
,`nomville` varchar(100)
,`idpays` int(11)
,`nompays` varchar(100)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_vol`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_vol` (
`idprestation` varchar(50)
,`compagnie` varchar(100)
,`classe` varchar(50)
,`heure_depart` time
,`heure_arrivee` time
,`date_arrivee` date
,`date_depart` date
,`place` int(11)
,`statut` enum('Disponible','Annulé')
,`numero` varchar(50)
,`idville_depart` int(11)
,`idville_arrivee` int(11)
,`depart` varchar(100)
,`arrivee` varchar(100)
,`idcompagnie` int(11)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_voyage`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_voyage` (
`idprestation` varchar(50)
,`titre` varchar(100)
,`description` text
,`prix` decimal(10,2)
,`disponibilite` tinyint(1)
,`iddestination` varchar(50)
,`nomdestination` varchar(150)
,`nomville` varchar(100)
,`nompays` varchar(100)
,`date_depart` datetime
,`date_retour` datetime
,`duree` int(8)
,`nombre_voyageurs` int(11)
,`programme` text
);

-- --------------------------------------------------------

--
-- Structure de la vue `vue_activite`
--
DROP TABLE IF EXISTS `vue_activite`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_activite`  AS SELECT `a`.`idprestation` AS `idprestation`, `p`.`nom` AS `nom`, `p`.`description` AS `description`, `p`.`prix` AS `prix`, `p`.`disponibilite` AS `disponibilite`, `p`.`iddestination` AS `iddestination`, `d`.`nomdestination` AS `nomdestination`, `a`.`categorie` AS `categorie`, `a`.`lieu` AS `lieu`, `a`.`duree` AS `duree`, `a`.`creneau` AS `creneau` FROM ((`activite` `a` join `prestation` `p` on(`p`.`idprestation` = `a`.`idprestation`)) left join `destination` `d` on(`d`.`iddestination` = `p`.`iddestination`)) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_avis`
--
DROP TABLE IF EXISTS `vue_avis`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_avis`  AS SELECT `a`.`idavis` AS `idavis`, `a`.`idutilisateur` AS `idutilisateur`, `u`.`prenom` AS `prenom`, `u`.`nom` AS `nom`, `u`.`email` AS `email`, `a`.`iddestination` AS `iddestination`, `d`.`nomdestination` AS `nomdestination`, `v`.`nomville` AS `nomville`, `pa`.`nompays` AS `nompays`, `a`.`idprestation` AS `idprestation`, `p`.`nom` AS `nomprestation`, `p`.`typeprestation` AS `typeprestation`, `a`.`note` AS `note`, `a`.`titre` AS `titre`, `a`.`commentaire` AS `commentaire`, `a`.`statut` AS `statut`, `a`.`date_avis` AS `date_avis`, `a`.`reponse` AS `reponse`, `a`.`date_reponse` AS `date_reponse` FROM (((((`avis` `a` join `utilisateur` `u` on(`u`.`idutilisateur` = `a`.`idutilisateur`)) join `destination` `d` on(`d`.`iddestination` = `a`.`iddestination`)) left join `ville` `v` on(`v`.`idville` = `d`.`idville`)) left join `pays` `pa` on(`pa`.`idpays` = `v`.`idpays`)) left join `prestation` `p` on(`p`.`idprestation` = `a`.`idprestation`)) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_destinations`
--
DROP TABLE IF EXISTS `vue_destinations`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_destinations`  AS SELECT `d`.`iddestination` AS `iddestination`, `d`.`description` AS `description`, `d`.`categorie` AS `categorie`, `d`.`image` AS `image`, `d`.`prix` AS `prix`, `d`.`nomdestination` AS `nomdestination`, `d`.`statut` AS `statut`, `d`.`idville` AS `idville`, `v`.`nomville` AS `nomville`, `p`.`nompays` AS `nompays`, (select count(0) from `reservation` `r` where `r`.`iddestination` = `d`.`iddestination`) AS `nbreservations` FROM ((`destination` `d` join `ville` `v` on(`v`.`idville` = `d`.`idville`)) join `pays` `p` on(`p`.`idpays` = `v`.`idpays`)) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_hebergement`
--
DROP TABLE IF EXISTS `vue_hebergement`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_hebergement`  AS SELECT `h`.`idprestation` AS `idprestation`, `h`.`nom_etablissement` AS `nom_etablissement`, `h`.`etoiles` AS `etoiles`, `h`.`prix` AS `prix`, `h`.`statut` AS `statut`, `h`.`image` AS `image`, `v`.`nomville` AS `ville`, `p`.`nompays` AS `pays` FROM ((`hebergement` `h` join `ville` `v` on(`h`.`idville` = `v`.`idville`)) join `pays` `p` on(`v`.`idpays` = `p`.`idpays`)) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_rapport_reservations`
--
DROP TABLE IF EXISTS `vue_rapport_reservations`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_rapport_reservations`  AS SELECT `r`.`idreservation` AS `idreservation`, `r`.`datereservation` AS `datereservation`, cast(`r`.`datereservation` as date) AS `jour`, `r`.`montant_total` AS `montant_total`, `r`.`statut` AS `statut_brut`, CASE WHEN lcase(`r`.`statut`) like 'confirm%' THEN 'confirmee' WHEN lcase(`r`.`statut`) like 'annul%' OR lcase(`r`.`statut`) like 'cancel%' THEN 'annulee' ELSE 'attente' END AS `statut_normalise`, `r`.`idclient` AS `idclient`, `c`.`nom` AS `nom`, `c`.`prenom` AS `prenom`, `c`.`email` AS `email`, `r`.`iddestination` AS `iddestination`, `d`.`nomdestination` AS `nomdestination`, `d`.`categorie` AS `categorie`, `v`.`nomville` AS `nomville`, `p`.`nompays` AS `nompays` FROM ((((`reservation` `r` left join `client` `c` on(`c`.`idclient` = `r`.`idclient`)) left join `destination` `d` on(`d`.`iddestination` = `r`.`iddestination`)) left join `ville` `v` on(`v`.`idville` = `d`.`idville`)) left join `pays` `p` on(`p`.`idpays` = `v`.`idpays`)) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_reservation`
--
DROP TABLE IF EXISTS `vue_reservation`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_reservation`  AS SELECT `r`.`idreservation` AS `idreservation`, `r`.`datereservation` AS `datereservation`, `r`.`statut` AS `statut`, `r`.`montant_total` AS `montant_total`, `c`.`idclient` AS `idclient`, `c`.`nom` AS `nom`, `c`.`prenom` AS `prenom`, `c`.`email` AS `email`, `d`.`iddestination` AS `iddestination`, `d`.`nomdestination` AS `nomdestination`, `v`.`nomville` AS `ville`, `p`.`nompays` AS `pays` FROM ((((`reservation` `r` join `client` `c` on(`c`.`idclient` = `r`.`idclient`)) left join `destination` `d` on(`d`.`iddestination` = `r`.`iddestination`)) left join `ville` `v` on(`v`.`idville` = `d`.`idville`)) left join `pays` `p` on(`p`.`idpays` = `v`.`idpays`)) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_statistiques`
--
DROP TABLE IF EXISTS `vue_statistiques`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_statistiques`  AS SELECT (select count(`reservation`.`idreservation`) from `reservation`) AS `totalreservation`, (select count(`client`.`idclient`) from `client`) AS `totalclient`, (select count(`destination`.`iddestination`) from `destination`) AS `totaldestination` ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_villes`
--
DROP TABLE IF EXISTS `vue_villes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_villes`  AS SELECT `v`.`idville` AS `idville`, `v`.`nomville` AS `nomville`, `p`.`idpays` AS `idpays`, `p`.`nompays` AS `nompays` FROM (`ville` `v` join `pays` `p` on(`p`.`idpays` = `v`.`idpays`)) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_vol`
--
DROP TABLE IF EXISTS `vue_vol`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_vol`  AS SELECT `v`.`idprestation` AS `idprestation`, `c`.`nomcompagnie` AS `compagnie`, `v`.`classe` AS `classe`, `v`.`heure_depart` AS `heure_depart`, `v`.`heure_arrivee` AS `heure_arrivee`, `v`.`date_arrivee` AS `date_arrivee`, `v`.`date_depart` AS `date_depart`, `v`.`place` AS `place`, `v`.`statut` AS `statut`, `v`.`numero` AS `numero`, `v`.`idville_depart` AS `idville_depart`, `v`.`idville_arrivee` AS `idville_arrivee`, `vd`.`nomville` AS `depart`, `va`.`nomville` AS `arrivee`, `v`.`idcompagnie` AS `idcompagnie` FROM (((`vol` `v` join `compagnie` `c` on(`c`.`idcompagnie` = `v`.`idcompagnie`)) join `ville` `vd` on(`vd`.`idville` = `v`.`idville_depart`)) join `ville` `va` on(`va`.`idville` = `v`.`idville_arrivee`)) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_voyage`
--
DROP TABLE IF EXISTS `vue_voyage`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_voyage`  AS SELECT `vo`.`idprestation` AS `idprestation`, `p`.`nom` AS `titre`, `p`.`description` AS `description`, `p`.`prix` AS `prix`, `p`.`disponibilite` AS `disponibilite`, `p`.`iddestination` AS `iddestination`, `d`.`nomdestination` AS `nomdestination`, `v`.`nomville` AS `nomville`, `pa`.`nompays` AS `nompays`, `vo`.`date_depart` AS `date_depart`, `vo`.`date_retour` AS `date_retour`, to_days(`vo`.`date_retour`) - to_days(`vo`.`date_depart`) + 1 AS `duree`, `vo`.`nombre_voyageurs` AS `nombre_voyageurs`, `vo`.`programme` AS `programme` FROM ((((`voyage` `vo` join `prestation` `p` on(`p`.`idprestation` = `vo`.`idprestation`)) left join `destination` `d` on(`d`.`iddestination` = `p`.`iddestination`)) left join `ville` `v` on(`v`.`idville` = `d`.`idville`)) left join `pays` `pa` on(`pa`.`idpays` = `v`.`idpays`)) ;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `activite`
--
ALTER TABLE `activite`
  ADD PRIMARY KEY (`idprestation`);

--
-- Index pour la table `avis`
--
ALTER TABLE `avis`
  ADD PRIMARY KEY (`idavis`),
  ADD KEY `idx_avis_statut` (`statut`),
  ADD KEY `idx_avis_destination` (`iddestination`),
  ADD KEY `fk_avis_utilisateur` (`idutilisateur`),
  ADD KEY `fk_avis_prestation` (`idprestation`);

--
-- Index pour la table `chambre`
--
ALTER TABLE `chambre`
  ADD PRIMARY KEY (`idchambre`),
  ADD KEY `fk_chambre_hotel` (`idhotel`);

--
-- Index pour la table `client`
--
ALTER TABLE `client`
  ADD PRIMARY KEY (`idclient`);

--
-- Index pour la table `compagnie`
--
ALTER TABLE `compagnie`
  ADD PRIMARY KEY (`idcompagnie`),
  ADD UNIQUE KEY `nomcompagnie` (`nomcompagnie`);

--
-- Index pour la table `destination`
--
ALTER TABLE `destination`
  ADD PRIMARY KEY (`iddestination`),
  ADD KEY `fk_destination_ville` (`idville`);

--
-- Index pour la table `document`
--
ALTER TABLE `document`
  ADD PRIMARY KEY (`iddocument`);

--
-- Index pour la table `hebergement`
--
ALTER TABLE `hebergement`
  ADD PRIMARY KEY (`idprestation`),
  ADD KEY `fk_hebergement_ville` (`idville`);

--
-- Index pour la table `hotel`
--
ALTER TABLE `hotel`
  ADD PRIMARY KEY (`idhotel`),
  ADD KEY `fk_hotel_destination` (`iddestination`);

--
-- Index pour la table `media_destination`
--
ALTER TABLE `media_destination`
  ADD PRIMARY KEY (`idmedia`),
  ADD KEY `idx_media_destination` (`iddestination`);

--
-- Index pour la table `media_prestation`
--
ALTER TABLE `media_prestation`
  ADD PRIMARY KEY (`idmedia`),
  ADD KEY `idx_media_prestation` (`idprestation`);

--
-- Index pour la table `paiement`
--
ALTER TABLE `paiement`
  ADD PRIMARY KEY (`idpaiement`);

--
-- Index pour la table `pays`
--
ALTER TABLE `pays`
  ADD PRIMARY KEY (`idpays`),
  ADD UNIQUE KEY `nompays` (`nompays`);

--
-- Index pour la table `prestation`
--
ALTER TABLE `prestation`
  ADD PRIMARY KEY (`idprestation`),
  ADD KEY `frk_destination_iddestination` (`iddestination`);

--
-- Index pour la table `reservation`
--
ALTER TABLE `reservation`
  ADD PRIMARY KEY (`idreservation`),
  ADD KEY `frk_client_idclient` (`idclient`),
  ADD KEY `frk_paiement_idpaiement` (`idpaiement`),
  ADD KEY `frk_document_iddocument` (`iddocument`),
  ADD KEY `fk_reservation_destination` (`iddestination`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`idutilisateur`),
  ADD UNIQUE KEY `uq_utilisateur_email` (`email`);

--
-- Index pour la table `ville`
--
ALTER TABLE `ville`
  ADD PRIMARY KEY (`idville`),
  ADD UNIQUE KEY `nomville` (`nomville`,`idpays`),
  ADD KEY `idpays` (`idpays`);

--
-- Index pour la table `vol`
--
ALTER TABLE `vol`
  ADD PRIMARY KEY (`idprestation`),
  ADD KEY `fk_vol_depart` (`idville_depart`),
  ADD KEY `fk_idville` (`idville_arrivee`),
  ADD KEY `fk_vol_compagnie` (`idcompagnie`);

--
-- Index pour la table `voyage`
--
ALTER TABLE `voyage`
  ADD PRIMARY KEY (`idprestation`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `avis`
--
ALTER TABLE `avis`
  MODIFY `idavis` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `compagnie`
--
ALTER TABLE `compagnie`
  MODIFY `idcompagnie` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `media_destination`
--
ALTER TABLE `media_destination`
  MODIFY `idmedia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT pour la table `media_prestation`
--
ALTER TABLE `media_prestation`
  MODIFY `idmedia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `pays`
--
ALTER TABLE `pays`
  MODIFY `idpays` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT pour la table `ville`
--
ALTER TABLE `ville`
  MODIFY `idville` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `activite`
--
ALTER TABLE `activite`
  ADD CONSTRAINT `fk_activite_prestation` FOREIGN KEY (`idprestation`) REFERENCES `prestation` (`idprestation`);

--
-- Contraintes pour la table `avis`
--
ALTER TABLE `avis`
  ADD CONSTRAINT `fk_avis_destination` FOREIGN KEY (`iddestination`) REFERENCES `destination` (`iddestination`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_avis_prestation` FOREIGN KEY (`idprestation`) REFERENCES `prestation` (`idprestation`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_avis_utilisateur` FOREIGN KEY (`idutilisateur`) REFERENCES `utilisateur` (`idutilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `chambre`
--
ALTER TABLE `chambre`
  ADD CONSTRAINT `fk_chambre_hotel` FOREIGN KEY (`idhotel`) REFERENCES `hotel` (`idhotel`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `destination`
--
ALTER TABLE `destination`
  ADD CONSTRAINT `fk_destination_ville` FOREIGN KEY (`idville`) REFERENCES `ville` (`idville`);

--
-- Contraintes pour la table `hebergement`
--
ALTER TABLE `hebergement`
  ADD CONSTRAINT `fk_hebergement_prestation` FOREIGN KEY (`idprestation`) REFERENCES `prestation` (`idprestation`),
  ADD CONSTRAINT `fk_hebergement_ville` FOREIGN KEY (`idville`) REFERENCES `ville` (`idville`);

--
-- Contraintes pour la table `hotel`
--
ALTER TABLE `hotel`
  ADD CONSTRAINT `fk_hotel_destination` FOREIGN KEY (`iddestination`) REFERENCES `destination` (`iddestination`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `media_destination`
--
ALTER TABLE `media_destination`
  ADD CONSTRAINT `fk_media_destination` FOREIGN KEY (`iddestination`) REFERENCES `destination` (`iddestination`) ON DELETE CASCADE;

--
-- Contraintes pour la table `media_prestation`
--
ALTER TABLE `media_prestation`
  ADD CONSTRAINT `fk_media_prestation` FOREIGN KEY (`idprestation`) REFERENCES `prestation` (`idprestation`) ON DELETE CASCADE;

--
-- Contraintes pour la table `prestation`
--
ALTER TABLE `prestation`
  ADD CONSTRAINT `frk_destination_iddestination` FOREIGN KEY (`iddestination`) REFERENCES `destination` (`iddestination`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Contraintes pour la table `reservation`
--
ALTER TABLE `reservation`
  ADD CONSTRAINT `fk_reservation_destination` FOREIGN KEY (`iddestination`) REFERENCES `destination` (`iddestination`),
  ADD CONSTRAINT `frk_client_idclient` FOREIGN KEY (`idclient`) REFERENCES `client` (`idclient`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `frk_document_iddocument` FOREIGN KEY (`iddocument`) REFERENCES `document` (`iddocument`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `frk_paiement_idpaiement` FOREIGN KEY (`idpaiement`) REFERENCES `paiement` (`idpaiement`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Contraintes pour la table `ville`
--
ALTER TABLE `ville`
  ADD CONSTRAINT `ville_ibfk_1` FOREIGN KEY (`idpays`) REFERENCES `pays` (`idpays`);

--
-- Contraintes pour la table `vol`
--
ALTER TABLE `vol`
  ADD CONSTRAINT `fk_idville` FOREIGN KEY (`idville_arrivee`) REFERENCES `ville` (`idville`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_vol_arrivee` FOREIGN KEY (`idville_arrivee`) REFERENCES `ville` (`idville`),
  ADD CONSTRAINT `fk_vol_compagnie` FOREIGN KEY (`idcompagnie`) REFERENCES `compagnie` (`idcompagnie`),
  ADD CONSTRAINT `fk_vol_depart` FOREIGN KEY (`idville_depart`) REFERENCES `ville` (`idville`),
  ADD CONSTRAINT `fk_vol_prestation` FOREIGN KEY (`idprestation`) REFERENCES `prestation` (`idprestation`);

--
-- Contraintes pour la table `voyage`
--
ALTER TABLE `voyage`
  ADD CONSTRAINT `voyage_ibfk_1` FOREIGN KEY (`idprestation`) REFERENCES `prestation` (`idprestation`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
