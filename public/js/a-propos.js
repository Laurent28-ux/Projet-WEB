// Page « À propos » : tracé de vol animé + formulaire de contact
(function () {
  var parcours = document.querySelector('.parcours');
  var svg = parcours.querySelector('.trace');
  var fond = svg.querySelector('.fond');
  var fait = svg.querySelector('.fait');
  var avion = svg.querySelector('.avion');
  var reperes = [].slice.call(parcours.querySelectorAll('.repere'));
  var escales = [].slice.call(parcours.querySelectorAll('.escale'));
  var points = [];
  var longueur = 0;
  var attente = false;

  // 1. Dessine la route à partir de la position réelle des repères
  function construire() {
    var base = parcours.getBoundingClientRect();

    points = reperes.map(function (r) {
      var b = r.getBoundingClientRect();
      return { x: b.left - base.left + b.width / 2, y: b.top - base.top + b.height / 2 };
    });

    var amplitude = window.innerWidth <= 800 ? 14 : 50;
    var etapes = [{ x: points[0].x, y: 0 }].concat(points);
    var d = 'M' + etapes[0].x + ' ' + etapes[0].y;

    for (var i = 1; i < etapes.length; i++) {
      var a = etapes[i - 1];
      var b = etapes[i];
      var sens = (i % 2) ? 1 : -1;
      var dy = b.y - a.y;
      d += ' C' + (a.x + sens * amplitude) + ' ' + (a.y + dy * 0.35) +
           ' ' + (b.x + sens * amplitude) + ' ' + (b.y - dy * 0.35) +
           ' ' + b.x + ' ' + b.y;
    }

    svg.setAttribute('viewBox', '0 0 ' + base.width + ' ' + base.height);
    fond.setAttribute('d', d);
    fait.setAttribute('d', d);
    longueur = fait.getTotalLength();
    fait.style.strokeDasharray = longueur + ' ' + longueur;
    mettreAJour();
  }

  // 2. Place l'avion selon le défilement et allume les étapes passées
  function mettreAJour() {
    attente = false;
    if (!longueur) return;

    var base = parcours.getBoundingClientRect();
    var ligne = window.innerHeight * 0.5 - base.top; // milieu de l'écran, dans le parcours

    // Cherche la distance sur la route où l'on se trouve à cette hauteur
    var bas = 0;
    var haut = longueur;
    for (var i = 0; i < 18; i++) {
      var milieu = (bas + haut) / 2;
      if (fait.getPointAtLength(milieu).y < ligne) { bas = milieu; } else { haut = milieu; }
    }
    var distance = ligne <= 0 ? 0 : (ligne >= base.height ? longueur : bas);

    var p = fait.getPointAtLength(distance);
    var avant = fait.getPointAtLength(Math.max(distance - 1, 0));
    var apres = fait.getPointAtLength(Math.min(distance + 1, longueur));
    var angle = Math.atan2(apres.y - avant.y, apres.x - avant.x) * 180 / Math.PI;

    avion.setAttribute('transform', 'translate(' + p.x + ' ' + p.y + ') rotate(' + angle + ') scale(1.3)');
    fait.style.strokeDashoffset = longueur - distance;

    escales.forEach(function (escale, i) {
      escale.classList.toggle('passe', points[i].y <= p.y + 1);
    });
  }

  function demander() {
    if (!attente) {
      attente = true;
      requestAnimationFrame(mettreAJour);
    }
  }

  window.addEventListener('scroll', demander, { passive: true });
  window.addEventListener('resize', construire);
  window.addEventListener('load', construire);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(construire);
  construire();

  // 3. Formulaire de contact : traité par le serveur (AProposController@envoyer).
  //    Si le message de remerciement est affiché, on lui donne le focus.
  var merci = document.getElementById('contact-ok');
  if (merci && !merci.hidden) {
    merci.focus();
    construire(); // le tracé peut changer de hauteur : on le recalcule
  }
})();
