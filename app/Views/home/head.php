  <!-- ===== STYLES DES ANIMATIONS (intégrés) ===== -->
  <style>
    /* ---------- 1. Entrée du bandeau ---------- */
    .js .recherche {
      opacity: 0;
      transform: translateY(24px);
    }
    .js .scene p {
      opacity: 0;
      transform: translateY(10px);
    }
    .js.page-chargee .recherche {
      opacity: 1;
      transform: none;
      transition: opacity 0.7s ease 0.3s, transform 0.7s ease 0.3s;
    }
    .js.page-chargee .scene p {
      opacity: 1;
      transform: none;
      transition: opacity 0.6s ease 0.7s, transform 0.6s ease 0.7s;
    }

    /* ---------- 2. En-tête ---------- */
    header {
      position: sticky;
      top: 0;
      z-index: 10;
      transition: box-shadow 0.3s ease;
    }
    header.entete-scroll {
      box-shadow: 0 2px 14px rgba(0, 0, 0, 0.12);
    }

    /* ---------- 3. Apparition au défilement ---------- */
    .js .a-reveler {
      opacity: 0;
      transform: translateY(18px);
      transition: opacity 0.5s ease var(--delai, 0ms),
                  transform 0.5s ease var(--delai, 0ms);
    }
    .js .a-reveler.visible {
      opacity: 1;
      transform: none;
    }

    /* Une fois apparue, la carte réagit tout de suite au survol */
    .js .a-reveler.revele-fini {
      transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .destination.revele-fini:hover,
    .carte.revele-fini:hover {
      transform: translateY(-4px);
    }
    .destination.revele-fini:hover {
      box-shadow: 0 10px 30px rgba(24, 0, 173, 0.25);
    }

    /* ---------- 4. Champ de date mis à jour ---------- */
    .champ-flash {
      animation: flash 0.8s ease;
    }
    @keyframes flash {
      0%   { background-color: rgba(255, 200, 0, 0.45); }
      100% { background-color: transparent; }
    }

    /* ---------- 5. Bouton Rechercher ---------- */
    .recherche button.en-cours {
      opacity: 0.75;
      pointer-events: none;
    }

    /* ---------- 6. Newsletter ---------- */
    .newsletter button {
      transition: background-color 0.3s ease, transform 0.2s ease;
    }
    .newsletter button.succes {
      background-color: #2e9e5b;
      color: #ffffff;
      transform: scale(1.04);
    }

    /* ---------- Accessibilité : moins de mouvement ---------- */
    @media (prefers-reduced-motion: reduce) {
      .newsletter button,
      header {
        transition: none !important;
      }
      .champ-flash {
        animation: none !important;
      }
    }
  </style>
