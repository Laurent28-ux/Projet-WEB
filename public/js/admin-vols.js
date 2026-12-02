// ===== Recherche et filtre des lignes =====
const search = document.querySelector('#catalog-search');
const filter = document.querySelector('#catalog-filter');
const noItems = document.querySelector('#no-items');
const items = [...document.querySelectorAll('#catalog-list > tr')];

function applyFilters() {
  const q = (search?.value || '').trim().toLowerCase();
  const status = filter?.value || 'all';
  let count = 0;
  items.forEach(item => {
    const visible = (item.dataset.search || '').includes(q)
      && (status === 'all' || item.dataset.status === status);
    item.hidden = !visible;
    count += Number(visible);
  });
  if (noItems) noItems.hidden = count > 0;
}
search?.addEventListener('input', applyFilters);
filter?.addEventListener('change', applyFilters);

// ===== Modale =====
const modal = document.querySelector('#catalog-modal');
const form = document.querySelector('#catalog-form');
const titre = document.getElementById('modal-title');
const boutonEnvoyer = document.getElementById('submit-button');
const selectCompagnie = document.getElementById('select-compagnie');
const blocNouvelleCompagnie = document.getElementById('champ-nouvelle-compagnie');

// Accès à un champ du formulaire par son nom
function champ(nom) {
  const element = form?.elements[nom];
  if (!element) {
    console.error(`Champ introuvable dans le formulaire : « ${nom} ».`);
  }
  // Objet factice : évite de planter, le message ci-dessus indique le vrai problème
  return element || { value: '', required: false, min: '' };
}

modal?.querySelector('.modal-close')?.addEventListener('click', () => modal.close());
modal?.querySelector('.modal-cancel')?.addEventListener('click', () => modal.close());

// Affiche le champ "nouvelle compagnie" seulement quand c'est nécessaire
function majCompagnie() {
  const nouvelle = selectCompagnie.value === 'nouvelle';
  blocNouvelleCompagnie.hidden = !nouvelle;
  champ('nouvelle_compagnie').required = nouvelle;
  if (!nouvelle) champ('nouvelle_compagnie').value = '';
}
selectCompagnie?.addEventListener('change', majCompagnie);

function definirMode(mode) {
  const modif = mode === 'modifier';
  champ('action').value = mode;
  titre.textContent = modif ? 'Modifier le vol' : 'Ajouter un vol';
  boutonEnvoyer.textContent = modif ? 'Enregistrer les modifications' : 'Enregistrer';
}

function ouvrirAjout() {
  definirMode('ajouter');
  form.querySelector('.form-errors')?.remove();
  champ('idprestation').value = '';
  ['numero', 'classe', 'date_depart', 'heure_depart',
   'date_arrivee', 'heure_arrivee', 'place', 'prix'].forEach(n => { champ(n).value = ''; });
  champ('idcompagnie').value = '';
  champ('idville_depart').value = '';
  champ('idville_arrivee').value = '';
  champ('iddestination').value = '';
  champ('statut').value = 'Disponible';
  majCompagnie();
  modal.showModal();
}

function ouvrirModification(ligne) {
  const d = ligne.dataset;
  definirMode('modifier');
  form.querySelector('.form-errors')?.remove();
  champ('idprestation').value = d.id;
  champ('idcompagnie').value = d.compagnieId;
  champ('numero').value = d.numero;
  champ('classe').value = d.classe;
  champ('idville_depart').value = d.villeDepart;
  champ('idville_arrivee').value = d.villeArrivee;
  champ('date_depart').value = d.dateDepart;
  champ('heure_depart').value = d.heureDepart;
  champ('date_arrivee').value = d.dateArrivee;
  champ('heure_arrivee').value = d.heureArrivee;
  champ('place').value = d.place;
  champ('prix').value = d.prix;
  champ('iddestination').value = d.destination;
  champ('statut').value = d.statut;
  majCompagnie();
  modal.showModal();
}

document.querySelector('#add-item')?.addEventListener('click', ouvrirAjout);

document.addEventListener('click', event => {
  const editButton = event.target.closest('.edit-item');
  if (editButton) {
    ouvrirModification(editButton.closest('tr'));
  }
});

// ===== Confort de saisie =====
champ('date_depart')?.addEventListener?.('change', () => {});
form?.elements['date_depart']?.addEventListener('change', () => {
  const dateDepart = champ('date_depart').value;
  champ('date_arrivee').min = dateDepart;
  if (!champ('date_arrivee').value) {
    champ('date_arrivee').value = dateDepart;
  }
});

// ===== Envoi : on vérifie, puis on laisse partir vers PHP =====
form?.addEventListener('submit', event => {
  if (champ('idville_depart').value === champ('idville_arrivee').value) {
    event.preventDefault();
    alert("Le départ et l'arrivée doivent être différents.");
  }
});

// ===== Suppression : confirmation avant envoi =====
document.querySelectorAll('.delete-form').forEach(f => {
  f.addEventListener('submit', event => {
    if (!confirm(`Supprimer le vol ${f.dataset.nom} ? Cette action est définitive.`)) {
      event.preventDefault();
    }
  });
});

// ===== Au chargement =====
majCompagnie();

// Si le serveur a renvoyé des erreurs : on rouvre la modale
// (le mode et les valeurs sont déjà remplis par PHP)
if (modal?.hasAttribute('data-open')) {
  modal.showModal();
}