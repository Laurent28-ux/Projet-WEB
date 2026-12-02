<?php
require_once __DIR__ . "/../Models/admin-reservations.php";

function e(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

function renderReservationsCards(array $reservations): void
{
    if ($reservations === []) {
        echo '<tr><td class="table-empty" colspan="6">Aucune réservation à afficher.</td></tr>';
        return;
    }

    foreach ($reservations as $reservation) {
        $prenomBrut = trim((string) ($reservation['prenom'] ?? ''));
        $nomBrut    = trim((string) ($reservation['nom'] ?? ''));

        $nomComplet  = e(trim($prenomBrut . ' ' . $nomBrut));
        $email       = e((string) ($reservation['email'] ?? ''));
        $ville       = e((string) ($reservation['ville'] ?? ''));
        $pays        = e((string) ($reservation['pays'] ?? ''));
        $destination = e((string) ($reservation['nomdestination'] ?? ''));

        // Initiales : J + D pour Jean Dupont
        $initiales = e(mb_strtoupper(
            mb_substr($prenomBrut, 0, 1, 'UTF-8') . mb_substr($nomBrut, 0, 1, 'UTF-8'),
            'UTF-8'
        ));

        // Date au format français
        $dateBrute = (string) ($reservation['datereservation'] ?? '');
        $date = $dateBrute !== '' ? date('d/m/Y à H:i', strtotime($dateBrute)) : '';

        $statutBrut = (string) ($reservation['statut'] ?? '');
        $statutClasse = match (mb_strtolower(trim($statutBrut), 'UTF-8')) {
            'confirmée', 'confirmee', 'confirmed'          => 'status--confirmed',
            'en attente', 'pending'                        => 'status--pending',
            'annulée', 'annulee', 'cancelled', 'canceled' => 'status--cancelled',
            default                                        => '',
        };

        $montant = (float) ($reservation['montant_total'] ?? 0);

        $recherche = e(mb_strtolower(
            "$prenomBrut $nomBrut " . ($reservation['email'] ?? '') . ' ' .
            ($reservation['ville'] ?? '') . ' ' . ($reservation['nomdestination'] ?? ''),
            'UTF-8'
        ));

        echo '<tr data-search="' . $recherche . '">';
        echo '<td><span class="client-cell"><span class="avatar avatar--blue">' . $initiales . '</span>';
        echo '<span><strong>' . $nomComplet . '</strong><small>' . $email . '</small></span></span></td>';
        echo '<td><span class="destination-cell"><strong>' . $destination . '</strong>';
        echo '<small>' . $ville . ($pays !== '' ? ', ' . $pays : '') . '</small></span></td>';
        echo '<td>' . e($date) . '</td>';
        echo '<td><strong>' . number_format($montant, 2, ',', ' ') . ' €</strong></td>';
        echo '<td><span class="status ' . $statutClasse . '">' . e($statutBrut) . '</span></td>';
        echo '<td><button class="row-menu" type="button" aria-label="Actions pour ' . $nomComplet . '">';
        echo '<i class="fa-solid fa-ellipsis" aria-hidden="true"></i></button></td>';
        echo '</tr>';
    }
}