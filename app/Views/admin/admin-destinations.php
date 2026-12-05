<?php
require_once __DIR__ . "/../../Controllers/admin-destinationsController.php";
$modeModif = $ancien['action'] === 'modifier';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Gestion des destinations | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../../../public/css/admin-destinations.css?v=5">
</head>

<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar">
                <button class="icon-button menu-toggle" type="button" aria-label="Ouvrir le menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="breadcrumb">
                    <span>Administration</span><i class="fa-solid fa-chevron-right"></i><strong>Destinations</strong>
                </div>
                <div class="topbar__actions">
                    <span class="topbar__date"><i class="fa-regular fa-calendar"></i> Mardi 24 novembre 2026</span>
                    <span class="avatar avatar--top">SL</span>
                </div>
            </header>

            <main class="dashboard">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">CATALOGUE VOYAGE</p>
                        <h1>Destinations</h1>
                        <p class="welcome-row__subtitle">Gérez les destinations proposées aux voyageurs.</p>
                    </div>
                    <button class="button button--primary" id="add-item" type="button">
                        <i class="fa-solid fa-plus"></i> Ajouter une destination
                    </button>
                </section>

                <?php if ($messageSucces): ?>
                    <p class="alert alert--success">
                        <i class="fa-solid fa-circle-check"></i> <?= echapper($messageSucces) ?>
                    </p>
                <?php endif; ?>

                <?php if ($erreurSuppression): ?>
                    <p class="alert alert--error">
                        <i class="fa-solid fa-circle-exclamation"></i> <?= echapper($erreurSuppression) ?>
                    </p>
                <?php endif; ?>

                <section class="catalog-toolbar panel">
                    <label class="table-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span class="sr-only">Rechercher</span>
                        <input id="catalog-search" type="search" placeholder="Ville, pays, catégorie...">
                    </label>
                    <label>
                        <span class="sr-only">Statut</span>
                        <select id="catalog-filter">
                            <option value="all">Tous les statuts</option>
                            <option value="active">Actives</option>
                            <option value="draft">Brouillons</option>
                        </select>
                    </label>
                </section>

                <section class="destination-grid" id="catalog-list">
                    <?php if (isset($destinations)) renderDestinationCards($destinations, $mediasParDestination ?? []); ?>
                </section>
                <p class="table-empty" id="no-items" hidden>Aucune destination ne correspond à cette recherche.</p>
            </main>
        </div>
    </div>
    <div class="sidebar-backdrop" hidden></div>

    <dialog class="catalog-modal" id="catalog-modal" <?= !empty($erreurs) ? 'data-open' : '' ?>>
        <form id="catalog-form" method="post" enctype="multipart/form-data"
            data-pays="<?= echapper($ancien['pays']) ?>"
            data-ville="<?= echapper((string) $ancien['idville']) ?>">

            <input type="hidden" name="action" value="<?= echapper($ancien['action']) ?>">
            <input type="hidden" name="iddestination" value="<?= echapper($ancien['iddestination']) ?>">

            <div class="modal-heading">
                <div>
                    <p class="eyebrow">CATALOGUE</p>
                    <h2 id="modal-title"><?= $modeModif ? 'Modifier la destination' : 'Ajouter une destination' ?></h2>
                </div>
                <button type="button" class="modal-close" aria-label="Fermer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <?php if (!empty($erreurs)): ?>
                <ul class="form-errors">
                    <?php foreach ($erreurs as $erreur): ?>
                        <li><?= echapper($erreur) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="form-grid">
                <label>Nom de la destination
                    <input type="text" name="nomdestination" maxlength="100" required
                        placeholder="Ex : Escapade à Dakar"
                        value="<?= echapper($ancien['nom']) ?>">
                </label>
                <label>Prix (£)
                    <input type="number" name="prix" min="0" step="0.01" required
                        value="<?= echapper($ancien['prix']) ?>">
                </label>
                <label>Catégorie
                    <input type="text" name="categorie" list="liste-categories" maxlength="50" required
                        placeholder="Culture, Plage, Luxe..."
                        value="<?= echapper($ancien['categorie']) ?>">
                    <datalist id="liste-categories">
                        <?php foreach ($categories ?? [] as $cat): ?>
                            <option value="<?= echapper($cat) ?>">
                            <?php endforeach; ?>
                    </datalist>
                </label>
                <label>Statut
                    <select name="statut">
                        <option value="active">Active</option>
                        <option value="brouillon" <?= $ancien['statut'] === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                    </select>
                </label>
                <label>Pays
                    <?php if (isset($villes)) listepays($villes); ?>
                </label>
                <label>Ville
                    <?php if (isset($villes)) listevilles($villes); ?>
                </label>
                <label class="form-grid__full">Description
                    <textarea name="description" rows="4" maxlength="1000"
                        placeholder="Ce qui rend cette destination unique..."><?= echapper($ancien['description']) ?></textarea>
                </label>
                <div class="form-grid__full media-section">
                    <div class="media-grid" id="medias-existants"></div>
                    <label for="medias-input" class="image-field">Images et vidéos
                        <input type="file" id="medias-input" name="medias[]" multiple
                            accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm"
                            <?= $modeModif ? '' : 'required' ?>>
                        <span class="image-hint" id="image-hint">
                            <?= $modeModif
                                ? 'Ajoutez de nouveaux fichiers, ou cochez « Supprimer » sur ceux dont vous ne voulez plus.'
                                : "Images (JPG, PNG, WEBP, GIF · 5 Mo max) et vidéos (MP4, WEBM · 50 Mo max). Cochez l'image principale." ?>
                        </span>
                    </label>
                    <div class="media-grid" id="destination-media-preview" aria-live="polite"></div>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="button button--outline modal-cancel">Annuler</button>
                <button type="submit" class="button button--primary" id="submit-button">
                    <?= $modeModif ? 'Enregistrer les modifications' : 'Enregistrer' ?>
                </button>
            </div>
        </form>
    </dialog>

    <script src="../../../public/js/admin-dashboard.js" defer></script>
    <script src="../../../public/js/admin-destinations.js?v=5" defer></script>
</body>

</html>