<?php
require_once __DIR__ . "/../../Controllers/admin-volsController.php";
$modeModif = $ancien['action'] === 'modifier';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Gestion des vols | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../../../public/css/admin-vols.css?v=4">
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
                    <span>Administration</span><i class="fa-solid fa-chevron-right"></i><strong>Vols</strong>
                </div>
                <div class="topbar__actions">
                    <span class="topbar__date"><i class="fa-regular fa-calendar"></i> Mardi 24 novembre 2026</span>
                    <span class="avatar avatar--top">SL</span>
                </div>
            </header>

            <main class="dashboard">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">TRANSPORT AÉRIEN</p>
                        <h1>Vols</h1>
                        <p class="welcome-row__subtitle">Gérez les vols, horaires et capacités disponibles.</p>
                    </div>
                    <button class="button button--primary" id="add-item" type="button">
                        <i class="fa-solid fa-plus"></i> Ajouter un vol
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
                        <input id="catalog-search" type="search" placeholder="Ville, compagnie, numéro...">
                    </label>
                    <label>
                        <span class="sr-only">Statut</span>
                        <select id="catalog-filter">
                            <option value="all">Tous les statuts</option>
                            <option value="active">Disponibles</option>
                            <option value="cancelled">Annulés</option>
                        </select>
                    </label>
                </section>

                <section class="panel table-panel">
                    <div class="table-scroll">
                        <table class="catalog-table">
                            <thead>
                                <tr>
                                    <th>Vol</th>
                                    <th>Trajet</th>
                                    <th>Départ</th>
                                    <th>Arrivée</th>
                                    <th>Places</th>
                                    <th>Prix</th>
                                    <th>Statut</th>
                                    <th><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody id="catalog-list">
                                <?php if (isset($vols)) rendervolsCards($vols); ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="table-empty" id="no-items" hidden>Aucun vol ne correspond à cette recherche.</p>
                </section>
            </main>
        </div>
    </div>
    <div class="sidebar-backdrop" hidden></div>

    <dialog class="catalog-modal" id="catalog-modal" <?= !empty($erreurs) ? 'data-open' : '' ?>>
        <form id="catalog-form" method="post">
            <input type="hidden" name="action" value="<?= echapper($ancien['action']) ?>">
            <input type="hidden" name="idprestation" value="<?= echapper($ancien['idprestation']) ?>">

            <div class="modal-heading">
                <div>
                    <p class="eyebrow">VOL</p>
                    <h2 id="modal-title"><?= $modeModif ? 'Modifier le vol' : 'Ajouter un vol' ?></h2>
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
                <label>Compagnie
                    <select name="idcompagnie" id="select-compagnie" required>
                        <?php optionsCompagnies($compagnies ?? [], (string) $ancien['idcompagnie']); ?>
                    </select>
                </label>
                <label>Numéro de vol
                    <input name="numero" maxlength="20" required placeholder="AF 760"
                           value="<?= echapper($ancien['numero']) ?>">
                </label>
                <label class="form-grid__full" id="champ-nouvelle-compagnie"
                       <?= $ancien['idcompagnie'] === 'nouvelle' ? '' : 'hidden' ?>>Nom de la nouvelle compagnie
                    <input name="nouvelle_compagnie" maxlength="100" placeholder="Ex : Royal Air Maroc"
                           value="<?= echapper($ancien['nouvelle_compagnie']) ?>">
                </label>
                <label>Départ
                    <select name="idville_depart" required>
                        <?php optionsVilles($villes ?? [], (int) $ancien['idville_depart']); ?>
                    </select>
                </label>
                <label>Arrivée
                    <select name="idville_arrivee" required>
                        <?php optionsVilles($villes ?? [], (int) $ancien['idville_arrivee']); ?>
                    </select>
                </label>
                <label>Date de départ
                    <input name="date_depart" type="date" required value="<?= echapper($ancien['date_depart']) ?>">
                </label>
                <label>Heure de départ
                    <input name="heure_depart" type="time" required value="<?= echapper($ancien['heure_depart']) ?>">
                </label>
                <label>Date d'arrivée
                    <input name="date_arrivee" type="date" required value="<?= echapper($ancien['date_arrivee']) ?>">
                </label>
                <label>Heure d'arrivée
                    <input name="heure_arrivee" type="time" required value="<?= echapper($ancien['heure_arrivee']) ?>">
                </label>
                <label>Classe
                    <input name="classe" list="liste-classes" maxlength="30" required placeholder="Economique"
                           value="<?= echapper($ancien['classe']) ?>">
                    <datalist id="liste-classes">
                        <?php foreach ($classes ?? [] as $c): ?>
                            <option value="<?= echapper($c) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </label>
                <label>Places
                    <input name="place" type="number" min="0" step="1" required
                           value="<?= echapper((string) $ancien['place']) ?>">
                </label>
                <label>Prix (€)
                    <input name="prix" type="number" min="0" step="0.01" required
                           value="<?= echapper((string) $ancien['prix']) ?>">
                </label>
                <label>Statut
                    <select name="statut">
                        <option value="Disponible">Disponible</option>
                        <option value="Annulé" <?= $ancien['statut'] === 'Annulé' ? 'selected' : '' ?>>Annulé</option>
                    </select>
                </label>
                <label class="form-grid__full">Destination associée
                    <select name="iddestination" required>
                        <?php optionsDestinations($destinations ?? [], (string) $ancien['iddestination']); ?>
                    </select>
                </label>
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
    <script src="../../../public/js/admin-vols.js?v=4" defer></script>
</body>

</html>