# Click & Go : site d'agence de voyage (PHP, architecture MVC)

## 1. Le MVC en 30 secondes

| Lettre | Dossier | Rôle | Exemple |
|---|---|---|---|
| **M**odèle | `app/Models` | Parle à la base de données (requêtes SQL), ne produit aucun HTML | `Prestation::search()` retourne la liste des offres |
| **V**ue | `app/Views` | Du HTML avec un peu de PHP pour afficher les données, aucune requête SQL | `recherche/offres.php` affiche les cartes |
| **C**ontrôleur | `app/Controllers` | Reçoit la demande, appelle le(s) modèle(s), choisit la vue | `RechercheController::index()` |

Le trajet d'une demande, par exemple `/offres/P010` :

1. Apache envoie toutes les adresses vers `public/index.php` (grâce à `public/.htaccess`).
2. `routes/web.php` dit : `/offres/{id}` => `RechercheController@show`.
3. Le contrôleur demande l'offre au modèle `Prestation::find('P010')`.
4. Il envoie les données à la vue `app/Views/recherche/offre.php`, qui est affichée dans le gabarit `layouts/` (header, navbar, footer).

## 2. Les dossiers

```
Projet-WEB/
├── public/            Seul dossier visible par le navigateur
│   ├── index.php      Point d'entrée unique
│   ├── .htaccess      Redirige les adresses vers index.php
│   └── css/ js/ img/  Fichiers statiques (img/destinations/ : photos des destinations)
├── routes/web.php     Liste des adresses du site
├── config/            database.example.php (à copier en database.php)
├── app/
│   ├── Core/          Outils communs : Router, Controller, Database, helpers.php
│   ├── Controllers/   Home, Auth, Recherche, Destination, Guide, APropos, Reservation, Espace, Paiement, Error
│   ├── Models/        Client, Prestation, Destination, Guide, APropos, Contact, Reservation, Paiement, Voyageur
│   └── Views/         layouts/, home/, auth/, recherche/, destination/, guides/, a-propos/, reservation/, paiement/, espace/, errors/
└── database/          clickgo.sql et migrations/ (à lancer dans l'ordre)
```

## 3. Installation (XAMPP)

1. Mettre le dossier dans `htdocs` : le site est alors sur `http://localhost/Projet-WEB/public/`.
2. Copier `config/database.example.php` en `config/database.php` et vérifier le port et le mot de passe.
3. Dans phpMyAdmin, importer `database/clickgo.sql` si la base n'existe pas, puis lancer dans l'ordre les fichiers de `database/migrations/` :
   `001` (mots de passe), `002` (colonnes de réservation et table voyageur), `003` à `005` (données de démonstration), `006` (messages du formulaire de contact).
4. Compte de test : `jean@gmail.com` / `test123`. Pour tester un administrateur, voir la fin de `001`.
5. Si les adresses ne marchent pas : vérifier que `mod_rewrite` est actif dans Apache (c'est le cas par défaut dans XAMPP).

## 4. Ajouter une page (exemple : « /contact »)

1. Route : dans `routes/web.php`, ajouter `$router->get('/contact', 'ContactController@index');`
2. Contrôleur : créer `app/Controllers/ContactController.php` avec une méthode `index()` qui appelle `$this->view('contact/contact', ['titre' => 'Contact']);`
3. Vue : créer `app/Views/contact/contact.php` (le header, la navbar et le footer sont ajoutés automatiquement).

Pour un lien ou une image, toujours passer par `url('contact')` et `asset('img/logo.jpg')` : ça marche quel que soit le dossier du site.

## 5. Pages « Guides » et « À propos »

| Adresse | Route (`routes/web.php`) | Contrôleur | Modèle | Vue |
|---|---|---|---|---|
| `/guides` | GET | `GuideController@index` | `Guide` | `guides/liste.php` |
| `/guides/premier-voyage` | GET | `GuideController@show` | `Guide` | `guides/show.php` |
| `/a-propos` | GET | `AProposController@index` | `APropos` | `a-propos/a-propos.php` |
| `/a-propos` (formulaire) | POST | `AProposController@envoyer` | `Contact` | retour vers `/a-propos#contact` |

- Ajouter un guide : copier un bloc dans `Guide::donnees()` (`app/Models/Guide.php`) et changer son identifiant. Rien d'autre à toucher.
- Texte, équipe et coordonnées de « À propos » : `app/Models/APropos.php`.
- Le formulaire de contact enregistre les messages dans la table `contact_message` (migration `006`).

## 6. Règles du groupe

- Pas de SQL dans les vues ni dans les contrôleurs : il va dans les modèles.
- Pas de HTML dans les modèles.
- Tout formulaire POST contient `<?= csrf_field() ?>` et le contrôleur vérifie `csrf_check()`.
- Les réglages de la base restent dans `config/database.php` (ignoré par Git).

## 7. Images des destinations

`visuel()` cherche, dans l'ordre : `public/img/destinations/<ville>.jpg|jpeg|png|webp` (vos photos), une photo en ligne connue,
l'illustration `<ville>.svg`, puis un dégradé. Pour mettre une vraie photo de Lisbonne : `public/img/destinations/lisbonne.jpg`.
Noms de fichiers : ville en minuscules, sans accent, espaces remplacés par `-` (`new-york.jpg`, `cote-amalfitaine.jpg`).
