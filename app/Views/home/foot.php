  <!-- ===== JAVASCRIPT (intégré) ===== -->
  <script>
    (function () {
      var racine = document.documentElement;
      var animer = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      /* ====== ANIMATIONS : désactivées si le visiteur préfère moins de mouvement ====== */
      if (animer) {
        // La classe "js" permet au CSS de cacher les éléments à révéler
        racine.classList.add('js');

        // ---------- 1. Entrée du bandeau ----------
        requestAnimationFrame(function () {
          requestAnimationFrame(function () {
            racine.classList.add('page-chargee');
          });
        });

        // ---------- 2. En-tête : ombre au défilement ----------
        var entete = document.querySelector('header');
        function majEntete() {
          entete.classList.toggle('entete-scroll', window.scrollY > 10);
        }
        window.addEventListener('scroll', majEntete, { passive: true });
        majEntete();

        // ---------- 3. Apparition des cartes au défilement ----------
        if ('IntersectionObserver' in window) {
          var cibles = document.querySelectorAll('.destination, .carte, .bloc, .newsletter');

          // Décalage progressif dans chaque grille
          document.querySelectorAll('.grille').forEach(function (grille) {
            grille.querySelectorAll('.destination, .carte, .bloc').forEach(function (el, i) {
              el.style.setProperty('--delai', (i * 90) + 'ms');
            });
          });

          cibles.forEach(function (el) { el.classList.add('a-reveler'); });

          var observateur = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (entree) {
              if (entree.isIntersecting) {
                var carte = entree.target;
                carte.classList.add('visible');
                carte.addEventListener('transitionend', function fin(ev) {
                  if (ev.target === carte && ev.propertyName === 'opacity') {
                    carte.classList.add('revele-fini');
                    carte.removeEventListener('transitionend', fin);
                  }
                });
                observateur.unobserve(carte);
              }
            });
          }, { threshold: 0.15 });

          cibles.forEach(function (el) { observateur.observe(el); });
        }
      }

      /* ====== FONCTIONNEL : toujours actif ====== */

      // ---------- 4. Recherche : retour ≥ départ ----------
      var depart = document.querySelector('input[name="depart"]');
      var retour = document.querySelector('input[name="retour"]');
      if (depart && retour) {
        // Date du jour dans le fuseau du visiteur, au format AAAA-MM-JJ
        var aujourdhui = new Date().toLocaleDateString('en-CA');
        depart.min = aujourdhui;
        retour.min = aujourdhui;

        depart.addEventListener('change', function () {
          retour.min = depart.value || aujourdhui;
          if (retour.value && retour.value < depart.value) retour.value = depart.value;
          retour.classList.remove('champ-flash');
          void retour.offsetWidth; // relance l'animation
          retour.classList.add('champ-flash');
        });
      }

      // ---------- 5. Bouton « Rechercher » ----------
      var formRecherche = document.querySelector('.recherche');
      if (formRecherche) {
        var boutonRecherche = formRecherche.querySelector('button[type="submit"]');

        formRecherche.addEventListener('submit', function () {
          boutonRecherche.classList.add('en-cours');
          boutonRecherche.textContent = 'Recherche…';
        });

        // Retour arrière du navigateur : on remet le bouton à son état normal
        window.addEventListener('pageshow', function () {
          boutonRecherche.classList.remove('en-cours');
          boutonRecherche.textContent = 'Rechercher';
        });
      }

      // ---------- 6. Newsletter ----------
      var formNews = document.querySelector('.newsletter form');
      if (formNews) {
        formNews.addEventListener('submit', function (e) {
          e.preventDefault();
          var bouton = formNews.querySelector('button');
          var champ = formNews.querySelector('input[type="email"]');
          bouton.textContent = 'Merci, c\u2019est noté';
          bouton.classList.add('succes');
          champ.value = '';
          setTimeout(function () {
            bouton.textContent = 'Je m\u2019inscris';
            bouton.classList.remove('succes');
          }, 3000);
        });
      }
    })();
  </script>
