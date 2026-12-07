-- ============================================================
-- Click & Go : messages du formulaire de contact (page « À propos »)
-- phpMyAdmin : base clickgo > onglet SQL. Relançable sans risque (MariaDB / XAMPP).
-- ============================================================
USE clickgo;

CREATE TABLE IF NOT EXISTS contact_message (
  idmessage INT NOT NULL AUTO_INCREMENT,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  sujet VARCHAR(100) NOT NULL,
  message TEXT NOT NULL,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idmessage)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
