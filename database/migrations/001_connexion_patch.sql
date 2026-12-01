-- ============================================================
-- Patch Click & Go : connexion / inscription
-- À exécuter dans phpMyAdmin : base clickgo > onglet SQL
-- Peut être relancé sans risque (MariaDB / XAMPP).
-- ============================================================

USE clickgo;

-- 1) client.motdepasse : VARCHAR(12) est trop court pour un hash password_hash() (60 caractères)
ALTER TABLE client
  MODIFY motdepasse VARCHAR(255) NOT NULL;

-- 2) client.telephone et client.preferences : le formulaire d'inscription
--    ne les demande pas, ils doivent donc accepter NULL
ALTER TABLE client
  MODIFY telephone INT NULL,
  MODIFY preferences VARCHAR(50) NULL;

-- 3) administrateur : ajout d'une colonne mot de passe (absente de la table d'origine)
ALTER TABLE administrateur
  ADD COLUMN IF NOT EXISTS motdepasse VARCHAR(255) NOT NULL DEFAULT '' AFTER email;

-- 4) Comptes de test : mot de passe en clair = test123 (stocké sous forme de hash)
UPDATE client
  SET motdepasse = '$2y$10$wuHqwEJQjhZNFtipPK9vUePDmhOnSpTPpFyWixXGh/ToYRAF28vbi';

-- 5) Mot de passe pour un administrateur existant : remplace A001 par son idadmin
-- UPDATE administrateur
--   SET motdepasse = '$2y$10$wuHqwEJQjhZNFtipPK9vUePDmhOnSpTPpFyWixXGh/ToYRAF28vbi'
--   WHERE idadmin = 'A001';

-- 5 bis) ... ou création d'un administrateur de test (admin@clickgo.fr / test123)
-- INSERT INTO administrateur (idadmin, nom, email, motdepasse, role)
--   VALUES ('A001', 'Admin', 'admin@clickgo.fr',
--           '$2y$10$wuHqwEJQjhZNFtipPK9vUePDmhOnSpTPpFyWixXGh/ToYRAF28vbi', 'admin');
