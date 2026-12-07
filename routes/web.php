<?php
// Table des routes : « méthode + adresse » => « Contrôleur@méthode ».
// {id} est un paramètre d'adresse, transmis à la méthode du contrôleur.
/** @var App\Core\Router $router */

// Pages publiques
$router->get('/',                 'HomeController@index');
$router->get('/offres',           'RechercheController@index');
$router->get('/offres/{id}',      'RechercheController@show');
$router->get('/destinations',     'DestinationController@index');
$router->get('/guides',           'GuideController@index');
$router->get('/guides/{id}',      'GuideController@show');
$router->get('/a-propos',         'AProposController@index');
$router->post('/a-propos',        'AProposController@envoyer');

// Compte
$router->get('/login',            'AuthController@login');
$router->post('/login',           'AuthController@login');
$router->get('/inscription',      'AuthController@inscription');
$router->post('/inscription',     'AuthController@inscription');
$router->get('/deconnexion',      'AuthController@logout');

// Réservation
$router->get('/reserver/{id}',    'ReservationController@reserver');
$router->post('/reserver/{id}',   'ReservationController@reserver');
$router->post('/reservations/annuler', 'ReservationController@annuler');
$router->get('/documents/{id}/billet', 'ReservationController@billet');

// Paiement et facture
$router->post('/paiement/confirmer',   'PaiementController@confirmer');
$router->get('/documents/{id}/facture', 'PaiementController@facture');

// Espace client et espace administrateur
$router->get('/espace',                    'EspaceController@index');
$router->post('/espace/voyageurs',         'EspaceController@ajouterVoyageur');
$router->post('/espace/voyageurs/supprimer', 'EspaceController@supprimerVoyageur');
$router->get('/admin',                     'EspaceController@admin');

// Anciennes adresses « .php » (anciens liens, favoris) : elles mènent aux nouvelles pages MVC.
$router->get('/offres.php',        'RechercheController@index');
$router->get('/guides.php',        'GuideController@index');
$router->get('/a-propos.php',      'AProposController@index');
$router->get('/destinations.php',  'DestinationController@index');
$router->get('/login.php',         'AuthController@login');
$router->post('/login.php',        'AuthController@login');
$router->get('/inscription.php',   'AuthController@inscription');
$router->post('/inscription.php',  'AuthController@inscription');
$router->get('/deconnexion.php',   'AuthController@logout');
$router->get('/espace_client.php', 'EspaceController@index');
$router->get('/accueil_admin.php', 'EspaceController@admin');
