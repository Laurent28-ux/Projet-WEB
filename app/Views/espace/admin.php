<div class="wrap">
    <div class="top">
        <div>
            <h1>Espace administrateur</h1>
            <p class="sub">Connecté en tant que <?php echo htmlspecialchars($nom); ?> (<?php echo htmlspecialchars($email); ?>)</p>
        </div>
        <div class="actions">
            <a class="a-line" href="<?= url('/') ?>">Voir le site</a>
            <a class="a-fill" href="<?= url('deconnexion') ?>">Se déconnecter</a>
        </div>
    </div>

    <div class="grid">
        <div class="card"><h2>Clients</h2><p>La gestion des clients viendra ici.</p></div>
        <div class="card"><h2>Réservations</h2><p>Le suivi des réservations viendra ici.</p></div>
        <div class="card"><h2>Prestations</h2><p>Vols, hébergements, voyages et activités.</p></div>
    </div>
</div>
