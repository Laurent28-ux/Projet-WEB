<?php
require_once __DIR__ . "/../Models/admin-vols.php";

function rendervolsCards(array $vols): void
{
    foreach ($vols as $vol) {
        $numero = htmlspecialchars((string) ($vol['numero'] ?? ''), ENT_QUOTES, 'UTF-8');
        $compagnie = htmlspecialchars((string) ($vol['compagnie'] ?? ''), ENT_QUOTES, 'UTF-8');
        $depart = htmlspecialchars((string) ($vol['depart'] ?? ''), ENT_QUOTES, 'UTF-8');
        $arrivee = htmlspecialchars((string) ($vol['arrivee'] ?? ''), ENT_QUOTES, 'UTF-8');
        $date_depart = htmlspecialchars(($vol['date_depart'] ?? ''), ENT_QUOTES, 'UTF-8');
        $date_arrivee = htmlspecialchars(($vol['date_arrivee'] ?? ''), ENT_QUOTES, 'UTF-8');
        $heure_depart = htmlspecialchars(($vol['heure_depart'] ?? ''), ENT_QUOTES, 'UTF-8');
        $heure_arrivee = htmlspecialchars(($vol['heure_arrivee'] ?? ''), ENT_QUOTES, 'UTF-8');
        $place = htmlspecialchars((string) ($vol['place'] ?? ''), ENT_QUOTES, 'UTF-8');
        $statut = (string) ($vol['statut'] ?? '');
        $recherche = strtolower(preg_replace('/\s+/', '', $numero) . ' ' . $depart . ' ' . $arrivee . ' ' . $compagnie);
        $recherche = htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8');
        $actif = in_array(strtolower($statut), ['active', 'actif', 'disponible', 'confirmed', 'confirmé', 'confirme'], true);
        $dataStatut = $actif ? 'active' : 'inactive';
        $classeStatut = $actif ? 'status--confirmed' : 'status--cancelled';
        $libelleStatut = $actif ? 'Disponible' : htmlspecialchars($statut, ENT_QUOTES, 'UTF-8');
        $dateDepartFormatee = $date_depart !== '' ? date('d M.', strtotime($date_depart)) : '';
        $dateArriveeFormatee = $date_arrivee !== '' ? date('d M.', strtotime($date_arrivee)) : '';

        echo '<tr data-search="' . $recherche . '" data-status="' . $dataStatut . '">';
        echo '<td><strong>' . $numero . '</strong><small>' . $compagnie . '</small></td>';
        echo '<td>' . $depart . ' → ' . $arrivee . '</td>';
        echo '<td><strong>' . $heure_depart . '</strong><small>' . $dateDepartFormatee . '</small></td>';
        echo '<td><strong>' . $heure_arrivee . '</strong><small>' . $dateArriveeFormatee . '</small></td>';
        echo '<td>' . $place . '</td>';
        echo '<td><span class="status ' . $classeStatut . '">' . $libelleStatut . '</span></td>';
        echo '<td><button class="row-menu edit-item"><i class="fa-solid fa-pen"></i></button>';
        echo '<button class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></td>';
        echo '</tr>';
    }
}
