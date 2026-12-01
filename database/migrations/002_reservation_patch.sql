-- ============================================================
-- Patch Click & Go : réservation en un clic + voyageurs
-- phpMyAdmin : base clickgo > onglet SQL. Relançable sans risque (MariaDB / XAMPP).
-- ============================================================
USE clickgo;

-- Nombre de voyageurs et de nuits choisis lors de la réservation
ALTER TABLE reservation
  ADD COLUMN IF NOT EXISTS nb_voyageurs INT NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS nb_nuits INT NOT NULL DEFAULT 0;

-- Voyageurs enregistrés par un client (page « Voyageurs enregistrés » de l'espace client)
CREATE TABLE IF NOT EXISTS voyageur (
  idvoyageur VARCHAR(50) NOT NULL,
  idclient VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  nom VARCHAR(50) NOT NULL,
  date_naissance DATE NOT NULL,
  PRIMARY KEY (idvoyageur),
  KEY idx_voyageur_client (idclient),
  CONSTRAINT fk_voyageur_client FOREIGN KEY (idclient) REFERENCES client (idclient) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
