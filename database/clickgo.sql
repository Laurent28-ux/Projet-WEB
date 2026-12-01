-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : ven. 06 nov. 2026 à 09:48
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
-- Structure de la table `administrateur`
--

CREATE TABLE `administrateur` (
  `idadmin` varchar(50) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `email` varchar(50) NOT NULL,
  `role` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `appliquer`
--

CREATE TABLE `appliquer` (
  `idprestation` varchar(50) NOT NULL,
  `idpromotion` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `article`
--

CREATE TABLE `article` (
  `idarticle` varchar(50) NOT NULL,
  `titre` varchar(50) NOT NULL,
  `contenu` varchar(50) NOT NULL,
  `datepublication` datetime NOT NULL,
  `idadmin` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `avis`
--

CREATE TABLE `avis` (
  `idavis` varchar(50) NOT NULL,
  `note` float NOT NULL,
  `commentaire` varchar(50) NOT NULL,
  `dateavis` datetime NOT NULL,
  `idclient` varchar(50) NOT NULL,
  `idprestation` varchar(50) NOT NULL,
  `idadmin` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
-- Structure de la table `composer`
--

CREATE TABLE `composer` (
  `idvoyage` varchar(50) NOT NULL,
  `idprestation` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `concernée`
--

CREATE TABLE `concernée` (
  `idreservation` varchar(50) NOT NULL,
  `idprestation` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `destination`
--

CREATE TABLE `destination` (
  `iddestination` varchar(50) NOT NULL,
  `pays` varchar(50) NOT NULL,
  `ville` varchar(50) NOT NULL,
  `description` varchar(50) NOT NULL,
  `categorie` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `destination`
--

INSERT INTO `destination` (`iddestination`, `pays`, `ville`, `description`, `categorie`) VALUES
('D001', 'France', 'Paris', 'Ville de lumiere', 'Culture'),
('D002', 'Japon', 'Tokyo', 'Capitale japonaise', 'Culture'),
('D003', 'Emirats arabes unis', 'Dubai', 'Ville touristique', 'Luxe'),
('D004', 'Espagne', 'Barcelone', 'Ville mediterraneenne', 'Plage');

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
('DOC002', 'Billet', '2026-11-05', 'billet002.pdf');

-- --------------------------------------------------------

--
-- Structure de la table `gerer`
--

CREATE TABLE `gerer` (
  `idprestation` varchar(50) NOT NULL,
  `idadmin` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `hebergement`
--

CREATE TABLE `hebergement` (
  `idprestation` varchar(50) NOT NULL,
  `nom_etablissement` varchar(100) NOT NULL,
  `type_hebergement` varchar(50) NOT NULL,
  `etoiles` decimal(2,1) DEFAULT NULL,
  `equipements` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
('P001', 'Vol Paris Tokyo', 'Vol aller simple', 850.00, 1, 'Vol', 'D002'),
('P002', 'Visite de Tokyo', 'Visite guidee', 80.00, 1, 'Activite', 'D002'),
('P003', 'Voyage Dubai', 'Sejour tout compris', 1500.00, 1, 'Voyage', 'D003'),
('P004', 'Location chambre', 'Chambre double', 120.00, 1, 'Hebergement', 'D001');

-- --------------------------------------------------------

--
-- Structure de la table `promotion`
--

CREATE TABLE `promotion` (
  `idpromotion` varchar(50) NOT NULL,
  `code` varchar(50) NOT NULL,
  `reduction` varchar(50) NOT NULL,
  `datedebut` datetime NOT NULL,
  `datefin` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `iddocument` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `reservation`
--

INSERT INTO `reservation` (`idreservation`, `datereservation`, `statut`, `montant_total`, `idclient`, `idpaiement`, `iddocument`) VALUES
('R001', '2026-11-05 17:46:31', 'Confirmee', 850, 'C001', 'PA001', 'DOC001'),
('R002', '2026-11-05 17:46:31', 'En attente', 450, 'C002', 'PA002', 'DOC002');

-- --------------------------------------------------------

--
-- Structure de la table `utiliser`
--

CREATE TABLE `utiliser` (
  `idclient` varchar(50) NOT NULL,
  `idpromotion` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `vol`
--

CREATE TABLE `vol` (
  `idprestation` varchar(50) NOT NULL,
  `compagnie` varchar(100) NOT NULL,
  `depart` datetime NOT NULL,
  `arrivee` datetime NOT NULL,
  `classe` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `vol`
--

INSERT INTO `vol` (`idprestation`, `compagnie`, `depart`, `arrivee`, `classe`) VALUES
('P001', 'Air France', '2026-12-10 10:00:00', '2026-12-11 08:00:00', 'Economique');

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
-- Index pour les tables déchargées
--

--
-- Index pour la table `activite`
--
ALTER TABLE `activite`
  ADD PRIMARY KEY (`idprestation`);

--
-- Index pour la table `administrateur`
--
ALTER TABLE `administrateur`
  ADD PRIMARY KEY (`idadmin`);

--
-- Index pour la table `appliquer`
--
ALTER TABLE `appliquer`
  ADD PRIMARY KEY (`idprestation`,`idpromotion`);

--
-- Index pour la table `article`
--
ALTER TABLE `article`
  ADD PRIMARY KEY (`idarticle`);

--
-- Index pour la table `avis`
--
ALTER TABLE `avis`
  ADD PRIMARY KEY (`idavis`);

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
-- Index pour la table `composer`
--
ALTER TABLE `composer`
  ADD PRIMARY KEY (`idvoyage`,`idprestation`),
  ADD KEY `idprestation` (`idprestation`);

--
-- Index pour la table `concernée`
--
ALTER TABLE `concernée`
  ADD PRIMARY KEY (`idreservation`,`idprestation`);

--
-- Index pour la table `destination`
--
ALTER TABLE `destination`
  ADD PRIMARY KEY (`iddestination`);

--
-- Index pour la table `document`
--
ALTER TABLE `document`
  ADD PRIMARY KEY (`iddocument`);

--
-- Index pour la table `gerer`
--
ALTER TABLE `gerer`
  ADD PRIMARY KEY (`idprestation`,`idadmin`);

--
-- Index pour la table `hebergement`
--
ALTER TABLE `hebergement`
  ADD PRIMARY KEY (`idprestation`);

--
-- Index pour la table `hotel`
--
ALTER TABLE `hotel`
  ADD PRIMARY KEY (`idhotel`),
  ADD KEY `fk_hotel_destination` (`iddestination`);

--
-- Index pour la table `paiement`
--
ALTER TABLE `paiement`
  ADD PRIMARY KEY (`idpaiement`);

--
-- Index pour la table `prestation`
--
ALTER TABLE `prestation`
  ADD PRIMARY KEY (`idprestation`),
  ADD KEY `frk_destination_iddestination` (`iddestination`);

--
-- Index pour la table `promotion`
--
ALTER TABLE `promotion`
  ADD PRIMARY KEY (`idpromotion`);

--
-- Index pour la table `reservation`
--
ALTER TABLE `reservation`
  ADD PRIMARY KEY (`idreservation`),
  ADD KEY `frk_client_idclient` (`idclient`),
  ADD KEY `frk_paiement_idpaiement` (`idpaiement`),
  ADD KEY `frk_document_iddocument` (`iddocument`);

--
-- Index pour la table `utiliser`
--
ALTER TABLE `utiliser`
  ADD PRIMARY KEY (`idclient`,`idpromotion`);

--
-- Index pour la table `vol`
--
ALTER TABLE `vol`
  ADD PRIMARY KEY (`idprestation`);

--
-- Index pour la table `voyage`
--
ALTER TABLE `voyage`
  ADD PRIMARY KEY (`idprestation`);

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `activite`
--
ALTER TABLE `activite`
  ADD CONSTRAINT `fk_activite_prestation` FOREIGN KEY (`idprestation`) REFERENCES `prestation` (`idprestation`);

--
-- Contraintes pour la table `chambre`
--
ALTER TABLE `chambre`
  ADD CONSTRAINT `fk_chambre_hotel` FOREIGN KEY (`idhotel`) REFERENCES `hotel` (`idhotel`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `composer`
--
ALTER TABLE `composer`
  ADD CONSTRAINT `composer_ibfk_1` FOREIGN KEY (`idvoyage`) REFERENCES `voyage` (`idprestation`),
  ADD CONSTRAINT `composer_ibfk_2` FOREIGN KEY (`idprestation`) REFERENCES `prestation` (`idprestation`);

--
-- Contraintes pour la table `hebergement`
--
ALTER TABLE `hebergement`
  ADD CONSTRAINT `fk_hebergement_prestation` FOREIGN KEY (`idprestation`) REFERENCES `prestation` (`idprestation`);

--
-- Contraintes pour la table `hotel`
--
ALTER TABLE `hotel`
  ADD CONSTRAINT `fk_hotel_destination` FOREIGN KEY (`iddestination`) REFERENCES `destination` (`iddestination`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `prestation`
--
ALTER TABLE `prestation`
  ADD CONSTRAINT `frk_destination_iddestination` FOREIGN KEY (`iddestination`) REFERENCES `destination` (`iddestination`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Contraintes pour la table `reservation`
--
ALTER TABLE `reservation`
  ADD CONSTRAINT `frk_client_idclient` FOREIGN KEY (`idclient`) REFERENCES `client` (`idclient`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `frk_document_iddocument` FOREIGN KEY (`iddocument`) REFERENCES `document` (`iddocument`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `frk_paiement_idpaiement` FOREIGN KEY (`idpaiement`) REFERENCES `paiement` (`idpaiement`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Contraintes pour la table `vol`
--
ALTER TABLE `vol`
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
