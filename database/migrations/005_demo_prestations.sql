-- ============================================================
-- Prestations supplémentaires pour la page des offres
-- À lancer après clickgo_demo_offres.sql. Relançable sans risque (INSERT IGNORE).
-- ============================================================
USE clickgo;

INSERT IGNORE INTO destination (iddestination, pays, ville, description, categorie) VALUES
('D011', 'Portugal', 'Lisbonne', 'Collines et fados', 'Culture'),
('D012', 'Grèce', 'Santorin', 'Couchers de soleil', 'Noces'),
('D013', 'Indonésie', 'Bali', 'Jungle et rizières', 'Nature'),
('D014', 'France', 'Chamonix', 'Au pied du Mont-Blanc', 'Nature'),
('D015', 'États-Unis', 'New York', 'La ville qui ne dort jamais', 'Culture');

INSERT IGNORE INTO prestation (idprestation, nom, description, prix, disponibilite, typeprestation, iddestination) VALUES
('P050', 'Lisbonne et Sintra', 'Vol + hôtel 4★ + visite de Sintra', 540.00, 1, 'Voyage', 'D011'),
('P051', 'Bali, jungle et rizières', 'Vol + villa + excursions', 1350.00, 1, 'Voyage', 'D013'),
('P052', 'Santorin en amoureux', 'Vol + suite vue sur la caldeira', 1190.00, 1, 'Voyage', 'D012'),
('P053', 'Chamonix, le grand bol d''air', 'Train + chalet + forfait randonnée', 399.00, 1, 'Voyage', 'D014'),
('P054', 'New York en ville', 'Vol + hôtel 4★ + City Pass', 1490.00, 1, 'Voyage', 'D015'),
('P060', 'Paris → Lisbonne', 'Vol aller-retour direct', 79.00, 1, 'Vol', 'D011'),
('P061', 'Paris → New York', 'Vol aller-retour direct', 420.00, 1, 'Vol', 'D015'),
('P062', 'Paris → Dubaï', 'Vol aller-retour direct', 380.00, 1, 'Vol', 'D003'),
('P070', 'Riad Dar Atlas', 'Riad 3★ avec patio et petit-déjeuner', 85.00, 1, 'Hebergement', 'D008'),
('P071', 'Santorini Cave Suites', 'Suite 5★ vue sur la caldeira', 210.00, 1, 'Hebergement', 'D012'),
('P072', 'Lisboa Charme Hotel', 'Hôtel 4★ au cœur de l''Alfama', 105.00, 1, 'Hebergement', 'D011'),
('P080', 'Plongée aux Maldives', 'Baptême de plongée avec moniteur', 90.00, 1, 'Activite', 'D010'),
('P081', 'Dîner-croisière sur la Seine', 'Dîner gastronomique sur un bateau', 75.00, 1, 'Activite', 'D001'),
('P082', 'Randonnée à la mer de Glace', 'Sortie encadrée avec un guide', 60.00, 1, 'Activite', 'D014'),
('P083', 'Balade à vélo à Lisbonne', 'Découverte des quartiers historiques', 35.00, 1, 'Activite', 'D011');

INSERT IGNORE INTO voyage (idprestation, date_depart, date_retour, nombre_voyageurs, programme) VALUES
('P050', '2027-05-20 08:00:00', '2027-05-24 20:00:00', 2, 'Tramway 28, Belém, palais de Sintra et soirée fado.'),
('P051', '2027-10-05 09:00:00', '2027-10-13 18:00:00', 2, 'Ubud, rizières de Tegalalang, temples et plages du sud.'),
('P052', '2027-06-03 09:00:00', '2027-06-08 18:00:00', 2, 'Oia au coucher du soleil, croisière sur la caldeira, dégustation de vins.'),
('P053', '2027-02-19 08:00:00', '2027-02-22 19:00:00', 2, 'Aiguille du Midi, randonnée à la mer de Glace, soirée au chalet.'),
('P054', '2027-11-05 10:00:00', '2027-11-11 19:00:00', 2, 'Central Park, Brooklyn Bridge, Broadway et musées avec le City Pass.');
INSERT IGNORE INTO vol (idprestation, compagnie, depart, arrivee, classe) VALUES
('P060', 'TAP Air Portugal', '2027-05-20 08:00:00', '2027-05-20 10:00:00', 'Economique'),
('P061', 'Air France', '2027-11-05 10:30:00', '2027-11-05 13:00:00', 'Economique'),
('P062', 'Emirates', '2027-01-15 09:00:00', '2027-01-15 18:30:00', 'Economique');
INSERT IGNORE INTO hebergement (idprestation, nom_etablissement, type_hebergement, etoiles, equipements) VALUES
('P070', 'Riad Dar Atlas', 'Riad', 3.0, 'Patio, petit-déjeuner, Wi-Fi'),
('P071', 'Santorini Cave Suites', 'Suite', 5.0, 'Piscine à débordement, vue caldeira'),
('P072', 'Lisboa Charme Hotel', 'Hôtel', 4.0, 'Terrasse, petit-déjeuner, Wi-Fi');
INSERT IGNORE INTO activite (idprestation, categorie, lieu, duree, creneau) VALUES
('P080', 'Nature', 'Maldives', '02:00:00', '2027-09-06 09:00:00'),
('P081', 'Culture', 'Paris', '03:00:00', '2027-02-13 20:00:00'),
('P082', 'Nature', 'Chamonix', '05:00:00', '2027-02-20 08:30:00'),
('P083', 'Culture', 'Lisbonne', '02:30:00', '2027-05-21 10:00:00');

INSERT IGNORE INTO promotion (idpromotion, code, reduction, datedebut, datefin) VALUES
('PR004', 'LISBONNE10', '10', '2026-11-01 00:00:00', '2027-12-31 23:59:59'),
('PR005', 'NYC12',      '12', '2026-11-01 00:00:00', '2027-12-31 23:59:59');
INSERT IGNORE INTO appliquer (idprestation, idpromotion) VALUES ('P050', 'PR004'), ('P054', 'PR005');

INSERT IGNORE INTO avis (idavis, note, commentaire, dateavis, idclient, idprestation) VALUES
('A023', 5,   'Lisbonne est un coup de cœur',          '2026-10-14 10:00:00', 'C001', 'P050'),
('A024', 4.5, 'Sintra est magique',                    '2026-10-18 10:00:00', 'C002', 'P050'),
('A025', 5,   'Des paysages et des rizières de rêve',  '2026-09-12 10:00:00', 'C003', 'P051'),
('A026', 5,   'Le coucher de soleil à Oia, wow',       '2026-08-25 10:00:00', 'C010', 'P052'),
('A027', 4,   'Super week-end à la montagne',          '2026-02-02 10:00:00', 'C001', 'P053'),
('A028', 4.5, 'New York, on y retourne',               '2026-10-30 10:00:00', 'C002', 'P054'),
('A029', 4.5, 'Riad très calme, accueil chaleureux',   '2026-06-18 10:00:00', 'C003', 'P070'),
('A030', 5,   'Piscine et vue à couper le souffle',    '2026-08-28 10:00:00', 'C010', 'P071');
