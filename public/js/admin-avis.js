// ===== Filtres : listes déroulantes appliquées tout de suite, recherche avec Entrée =====
const formFiltres = document.getElementById('form-filtres');
formFiltres?.querySelectorAll('select').forEach(select => {
  select.addEventListener('change', () => formFiltres.requestSubmit());
});

// ===== Fenêtre de réponse =====
const modal = document.getElementById('avis-modal');
const form = document.getElementById('avis-form');

modal?.querySelector('.modal-close')?.addEventListener('click', () => modal.close());
modal?.querySelector('.modal-cancel')?.addEventListener('click', () => modal.close());

// Étoiles pleines et vides, construites avec des éléments (pas de HTML injecté)
function dessinerEtoiles(conteneur, note) {
  conteneur.replaceChildren();
  conteneur.setAttribute('role', 'img');
  conteneur.setAttribute('aria-label', `${note} sur 5`);
  for (let i = 1; i <= 5; i++) {
    const etoile = document.createElement('i');
    etoile.className = `${i <= note ? 'fa-solid' : 'fa-regular'} fa-star`;
    etoile.setAttribute('aria-hidden', 'true');
    conteneur.append(etoile);
  }
}

// Rappelle l'avis auquel on répond
function remplirContexte(ligne) {
  const d = ligne.dataset;
  document.getElementById('avis-client').textContent = d.client;
  document.getElementById('avis-element').textContent = d.element;
  document.getElementById('avis-titre').textContent = d.titre;
  document.getElementById('avis-commentaire').textContent = d.commentaire;
  dessinerEtoiles(document.getElementById('avis-etoiles'), Number(d.note));
}

function ouvrirReponse(ligne) {
  form.querySelector('.form-errors')?.remove();
  form.elements['idavis'].value = ligne.dataset.id;
  form.elements['reponse'].value = ligne.dataset.reponse;
  remplirContexte(ligne);
  modal.showModal();
}

document.addEventListener('click', event => {
  const bouton = event.target.closest('.reply-avis');
  if (bouton) {
    ouvrirReponse(bouton.closest('tr'));
  }
});

// ===== Suppression : confirmation avant envoi =====
document.querySelectorAll('.delete-form').forEach(f => {
  f.addEventListener('submit', event => {
    if (!confirm(`Supprimer l'avis de ${f.dataset.nom} ? Cette action est définitive.`)) {
      event.preventDefault();
    }
  });
});

// ===== Si le serveur a renvoyé une erreur : on rouvre la fenêtre =====
// (la réponse saisie est déjà remise par PHP ; on retrouve l'avis pour afficher son contexte)
if (modal?.hasAttribute('data-open')) {
  const ligne = document.querySelector(`tr[data-id="${CSS.escape(form.elements['idavis'].value)}"]`);
  if (ligne) remplirContexte(ligne);
  modal.showModal();
}