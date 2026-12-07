// Page d'un guide : barre de progression de lecture
(function () {
  var article = document.getElementById('article');
  var barre = document.getElementById('barre');
  if (!article || !barre) return;
  var attente = false;

  function mettreAJour() {
    attente = false;
    var haut = article.getBoundingClientRect().top + window.scrollY;
    var hauteur = article.offsetHeight - window.innerHeight * 0.5;
    var avance = (window.scrollY + window.innerHeight * 0.5 - haut) / hauteur;
    barre.style.width = Math.min(Math.max(avance, 0), 1) * 100 + '%';
  }

  window.addEventListener('scroll', function () {
    if (!attente) { attente = true; requestAnimationFrame(mettreAJour); }
  }, { passive: true });
  window.addEventListener('resize', mettreAJour);
  mettreAJour();
})();
