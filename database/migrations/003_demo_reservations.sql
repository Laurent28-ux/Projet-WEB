-- ============================================================
-- Données de démonstration pour l'espace client Click & Go
-- À exécuter dans phpMyAdmin : base clickgo > onglet SQL
-- Peut être relancé sans risque (INSERT IGNORE).
-- Connexion de test : jean@gmail.com / test123 (après le patch de connexion)
-- ============================================================

USE clickgo;

-- Détails du voyage tout prêt « Voyage Dubai » (P003)
INSERT IGNORE INTO voyage (idprestation, date_depart, date_retour, nombre_voyageurs, programme) VALUES
('P003', '2027-01-15 08:00:00', '2027-01-22 20:00:00', 2,
 'Jour 1 : envol pour Dubai et installation. Jours 2 à 4 : Burj Khalifa, Dubai Mall et croisière en dhow. Jours 5 et 6 : désert et dîner sous les étoiles. Jour 7 : journée libre. Jour 8 : retour.');

-- Détails de l'hébergement P004
INSERT IGNORE INTO hebergement (idprestation, nom_etablissement, type_hebergement, etoiles, equipements) VALUES
('P004', 'Hôtel Paris Central', 'Hôtel', 4.0, 'Wi-Fi, petit-déjeuner');

-- Nouvelle réservation pour Jean Dupont (C001) : voyage Dubai, paiement en attente
INSERT IGNORE INTO paiement (idpaiement, date_paiement, montant, statut, reference_paiement) VALUES
('PA003', '2026-11-20 10:00:00', 600, 'En attente', 'REF003');
INSERT IGNORE INTO document (iddocument, typedocument, dategeneration, fichier) VALUES
('DOC003', 'Voucher', '2026-11-20', 'voucher003.pdf');
INSERT IGNORE INTO reservation (idreservation, datereservation, statut, montant_total, idclient, idpaiement, iddocument) VALUES
('R003', '2026-11-20 10:00:00', 'Confirmee', 1500, 'C001', 'PA003', 'DOC003');

-- Lien réservations -> prestations (la table concernée était vide)
INSERT IGNORE INTO `concernée` (idreservation, idprestation) VALUES
('R001', 'P001'),  -- Jean : vol Paris-Tokyo
('R001', 'P002'),  -- Jean : visite de Tokyo
('R002', 'P004'),  -- Sophie : chambre à Paris
('R003', 'P003');  -- Jean : voyage Dubai
