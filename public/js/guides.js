// Page « Guides et conseils » : filtres par catégorie + recherche
(function () {
  var boutons = document.querySelectorAll('.filtres button');
  var cartes = document.querySelectorAll('#liste-guides .carte');
  var champ = document.getElementById('recherche-guide');
  var message = document.getElementById('aucun-guide');
  var categorie = 'tous';

  function afficher() {
    var mot = champ.value.trim().toLowerCase();
    var visibles = 0;

    cartes.forEach(function (carte) {
      var bonneCategorie = categorie === 'tous' || carte.dataset.categorie === categorie;
      var bonTexte = carte.textContent.toLowerCase().indexOf(mot) !== -1;
      var montrer = bonneCategorie && bonTexte;

      if (montrer && carte.classList.contains('cache')) {
        carte.classList.remove('cache');
        carte.classList.remove('entre');
        void carte.offsetWidth; // relance l'animation
        carte.classList.add('entre');
      } else if (!montrer) {
        carte.classList.add('cache');
      }
      if (montrer) visibles++;
    });

    message.style.display = visibles === 0 ? 'block' : 'none';
  }

  boutons.forEach(function (bouton) {
    bouton.addEventListener('click', function () {
      boutons.forEach(function (b) { b.classList.remove('actif'); });
      bouton.classList.add('actif');
      categorie = bouton.dataset.filtre;
      afficher();
    });
  });

  champ.addEventListener('input', afficher);
})();
