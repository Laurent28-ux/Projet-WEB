-- ============================================================
-- Données de démonstration pour la page des offres Click & Go
-- phpMyAdmin : base clickgo > onglet SQL. Relançable sans risque (INSERT IGNORE).
-- ============================================================
USE clickgo;

-- Destinations (catégories utilisées par le filtre « Votre envie »)
INSERT IGNORE INTO destination (iddestination, pays, ville, description, categorie) VALUES
('D005', 'Grèce', 'Syros', 'Île des Cyclades', 'Plage'),
('D006', 'Italie', 'Côte Amalfitaine', 'Falaises et villages colorés', 'Plage'),
('D007', 'France', 'Menton', 'Riviera et citronniers', 'Plage'),
('D008', 'Maroc', 'Marrakech', 'Médina et jardins', 'Culture'),
('D009', 'Islande', 'Reykjavik', 'Volcans et aurores', 'Nature'),
('D010', 'Maldives', 'Malé', 'Lagons turquoise', 'Noces');

-- Prestations : voyages tout prêts, vols, hébergements, activités
INSERT IGNORE INTO prestation (idprestation, nom, description, prix, disponibilite, typeprestation, iddestination) VALUES
('P010', 'Les Cyclades en douceur', 'Vol + hôtel 4★ + petits-déjeuners', 629.00, 1, 'Voyage', 'D005'),
('P011', 'Escapade sur la Riviera', 'Train + hôtel 4★ + visite guidée', 459.00, 1, 'Voyage', 'D007'),
('P012', 'La dolce vita amalfitaine', 'Vol + hôtel vue mer + excursion', 646.00, 1, 'Voyage', 'D006'),
('P013', 'Barcelone côté mer', 'Vol + appartement + pass culture', 489.00, 1, 'Voyage', 'D004'),
('P014', 'Lagon des Maldives', 'Vol + villa sur pilotis + demi-pension', 2490.00, 1, 'Voyage', 'D010'),
('P015', 'Marrakech authentique', 'Vol + riad + atelier cuisine', 720.00, 1, 'Voyage', 'D008'),
('P016', 'Islande sauvage', 'Vol + voiture + nuits en lodge', 1290.00, 1, 'Voyage', 'D009'),
('P017', 'Tokyo express', 'Vol + hôtel + pass métro', 1890.00, 1, 'Voyage', 'D002'),
('P018', 'Week-end à Paris', 'Hôtel 4★ + croisière sur la Seine', 249.00, 1, 'Voyage', 'D001'),
('P020', 'Paris → Barcelone', 'Vol aller-retour direct', 111.00, 1, 'Vol', 'D004'),
('P021', 'Paris → Marrakech', 'Vol aller-retour direct', 139.00, 1, 'Vol', 'D008'),
('P030', 'Villa Azur, Menton', 'Hôtel 4★ · petit-déjeuner inclus', 132.00, 1, 'Hebergement', 'D007'),
('P031', 'Hôtel Cyclades Blue', 'Hôtel 3★ face à la mer', 95.00, 1, 'Hebergement', 'D005'),
('P040', 'Excursion à Positano', 'Sortie en bateau et baignade', 65.00, 1, 'Activite', 'D006'),
('P041', 'Cours de cuisine marocaine', 'Atelier avec un chef local', 55.00, 1, 'Activite', 'D008');

-- Détails des voyages (le prix est par personne)
INSERT IGNORE INTO voyage (idprestation, date_depart, date_retour, nombre_voyageurs, programme) VALUES
('P003', '2027-01-15 08:00:00', '2027-01-22 20:00:00', 2, 'Burj Khalifa, Dubai Mall, croisière en dhow, soirée dans le désert.'),
('P010', '2027-05-10 09:00:00', '2027-05-17 18:00:00', 2, 'Plages de Syros, villages de pierre blanche, escapade en bateau à Tinos.'),
('P011', '2027-04-06 09:00:00', '2027-04-10 18:00:00', 2, 'Vieille ville de Menton, jardins Val Rahmeh, visite guidée de la Riviera.'),
('P012', '2027-06-12 08:00:00', '2027-06-18 19:00:00', 2, 'Sorrente, Amalfi et Ravello, excursion à Positano, dîner face à la mer.'),
('P013', '2027-03-20 08:00:00', '2027-03-25 19:00:00', 2, 'Barceloneta, Sagrada Familia, parc Güell et tapas dans le Born.'),
('P014', '2027-09-04 08:00:00', '2027-09-12 19:00:00', 2, 'Villa sur pilotis, snorkeling, dîner romantique sur la plage.'),
('P015', '2027-03-08 08:00:00', '2027-03-12 19:00:00', 2, 'Médina, jardin Majorelle, souks et atelier de cuisine.'),
('P016', '2027-08-02 08:00:00', '2027-08-09 19:00:00', 2, 'Cercle d''or, cascades, sources chaudes et lagon bleu.'),
('P017', '2027-04-15 08:00:00', '2027-04-24 19:00:00', 2, 'Shibuya, temples d''Asakusa, Kyoto en train à grande vitesse.'),
('P018', '2027-02-12 08:00:00', '2027-02-14 20:00:00', 2, 'Croisière sur la Seine, Montmartre et dîner gourmand.');

-- Vols, hébergements, activités
INSERT IGNORE INTO vol (idprestation, compagnie, depart, arrivee, classe) VALUES
('P020', 'Air France', '2027-03-20 07:10:00', '2027-03-20 09:00:00', 'Economique'),
('P021', 'Royal Air Maroc', '2027-03-08 09:30:00', '2027-03-08 13:00:00', 'Economique');
INSERT IGNORE INTO hebergement (idprestation, nom_etablissement, type_hebergement, etoiles, equipements) VALUES
('P004', 'Hôtel Paris Central', 'Hôtel', 4.0, 'Wi-Fi, petit-déjeuner'),
('P030', 'Villa Azur', 'Hôtel', 4.0, 'Piscine, vue mer, petit-déjeuner'),
('P031', 'Hôtel Cyclades Blue', 'Hôtel', 3.0, 'Wi-Fi, terrasse');
INSERT IGNORE INTO activite (idprestation, categorie, lieu, duree, creneau) VALUES
('P040', 'Nature', 'Positano', '06:00:00', '2027-06-14 09:00:00'),
('P041', 'Culture', 'Marrakech', '03:00:00', '2027-03-09 15:00:00');

-- Promotions (reduction = pourcentage)
INSERT IGNORE INTO promotion (idpromotion, code, reduction, datedebut, datefin) VALUES
('PR001', 'DOLCE15', '15', '2026-11-01 00:00:00', '2027-12-31 23:59:59'),
('PR002', 'BCN20',   '20', '2026-11-01 00:00:00', '2027-12-31 23:59:59'),
('PR003', 'AZUR10',  '10', '2026-11-01 00:00:00', '2027-12-31 23:59:59');
INSERT IGNORE INTO appliquer (idprestation, idpromotion) VALUES
('P012', 'PR001'), ('P020', 'PR002'), ('P030', 'PR003');

-- Avis (commentaire limité à 50 caractères par la base)
INSERT IGNORE INTO avis (idavis, note, commentaire, dateavis, idclient, idprestation) VALUES
('A001', 5,   'Séjour magnifique, tout était parfait', '2026-10-02 10:00:00', 'C001', 'P010'),
('A002', 5,   'À refaire sans hésiter',                '2026-10-05 11:00:00', 'C002', 'P010'),
('A003', 4.5, 'Hôtel agréable et personnel adorable',  '2026-10-09 09:30:00', 'C003', 'P010'),
('A004', 5,   'Organisation impeccable',               '2026-10-12 16:00:00', 'C010', 'P010'),
('A005', 5,   'Une belle découverte',                  '2026-09-20 10:00:00', 'C001', 'P011'),
('A006', 4.5, 'Très bon rapport qualité-prix',         '2026-09-25 14:00:00', 'C002', 'P011'),
('A007', 4.5, 'Superbe, mais un peu court',            '2026-09-28 12:00:00', 'C003', 'P012'),
('A008', 5,   'Vue mer incroyable',                    '2026-10-01 18:00:00', 'C010', 'P012'),
('A009', 4,   'Ville vivante, appartement bien situé', '2026-08-15 10:00:00', 'C001', 'P013'),
('A010', 5,   'Conseillère très réactive',             '2026-08-18 10:00:00', 'C002', 'P013'),
('A011', 5,   'Un rêve les yeux ouverts',              '2026-07-10 10:00:00', 'C003', 'P014'),
('A012', 5,   'Lune de miel inoubliable',              '2026-07-12 10:00:00', 'C010', 'P014'),
('A013', 4,   'Atelier de cuisine passionnant',        '2026-06-03 10:00:00', 'C001', 'P015'),
('A014', 4.5, 'Riad charmant au cœur de la médina',    '2026-06-06 10:00:00', 'C002', 'P015'),
('A015', 5,   'Paysages à couper le souffle',          '2026-08-30 10:00:00', 'C003', 'P016'),
('A016', 4,   'Beaucoup de route mais ça vaut le coup','2026-09-02 10:00:00', 'C010', 'P016'),
('A017', 4.5, 'Programme riche et bien organisé',      '2026-05-14 10:00:00', 'C001', 'P017'),
('A018', 4,   'Parfait pour un week-end',              '2026-04-20 10:00:00', 'C002', 'P018'),
('A019', 5,   'Excellent séjour tout compris',         '2026-03-10 10:00:00', 'C003', 'P003'),
('A020', 4.5, 'Vol ponctuel et confortable',           '2026-08-01 10:00:00', 'C001', 'P020'),
('A021', 5,   'Piscine superbe, petit-déjeuner top',   '2026-07-22 10:00:00', 'C002', 'P030'),
('A022', 4,   'Sortie en bateau très agréable',        '2026-07-05 10:00:00', 'C010', 'P040');
