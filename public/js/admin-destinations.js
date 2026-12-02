// ===== Recherche et filtre des cartes =====
const search = document.querySelector('#catalog-search');
const filter = document.querySelector('#catalog-filter');
const noItems = document.querySelector('#no-items');
const items = [...document.querySelectorAll('#catalog-list > *')];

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

// ===== Éléments de la modale =====
const modal = document.querySelector('#catalog-modal');
const form = document.querySelector('#catalog-form');
const champ = nom => form?.elements[nom];
const titre = document.getElementById('modal-title');
const boutonEnvoyer = document.getElementById('submit-button');
const imageInput = document.getElementById('chemin_image');
const imageHint = document.getElementById('image-hint');
const preview = document.getElementById('destination-image-preview');
const paysSelect = document.getElementById('destination-country');
const villeSelect = document.getElementById('destination-city');

modal?.querySelector('.modal-close')?.addEventListener('click', () => modal.close());
modal?.querySelector('.modal-cancel')?.addEventListener('click', () => modal.close());

// ===== Pays -> villes =====
const toutesLesVilles = villeSelect
  ? [...villeSelect.querySelectorAll('option[data-pays]')]
  : [];

function filtrerVilles() {
  if (!paysSelect || !villeSelect) return;
  const pays = paysSelect.value;
  villeSelect.querySelectorAll('option[data-pays]').forEach(o => o.remove());
  toutesLesVilles
    .filter(o => o.dataset.pays === pays)
    .forEach(o => villeSelect.append(o));
  villeSelect.value = '';
  villeSelect.disabled = pays === '';
}
paysSelect?.addEventListener('change', filtrerVilles);

function choisirVille(pays, idville) {
  if (!paysSelect || !villeSelect) return;
  paysSelect.value = pays || '';
  filtrerVilles();
  villeSelect.value = idville || '';
}

// ===== Aperçu de l'image =====
function afficherApercu(src, legende) {
  if (!preview) return;
  preview.replaceChildren();
  if (!src) return;
  const figure = document.createElement('figure');
  const image = document.createElement('img');
  const caption = document.createElement('figcaption');
  image.src = src;
  image.alt = legende;
  caption.textContent = legende;
  figure.append(image, caption);
  preview.append(figure);
}

imageInput?.addEventListener('change', event => {
  const file = event.target.files[0];
  if (file && file.type.startsWith('image/')) {
    const url = URL.createObjectURL(file);
    afficherApercu(url, file.name);
    preview.querySelector('img').onload = () => URL.revokeObjectURL(url);
  } else {
    preview?.replaceChildren();
  }
});

// ===== Modes ajout / modification =====
function definirMode(mode) {
  const modif = mode === 'modifier';
  champ('action').value = mode;
  titre.textContent = modif ? 'Modifier la destination' : 'Ajouter une destination';
  boutonEnvoyer.textContent = modif ? 'Enregistrer les modifications' : 'Enregistrer';
  imageInput.required = !modif;
  imageHint.textContent = modif
    ? "Laissez vide pour garder l'image actuelle. JPG, PNG, WEBP ou GIF, 5 Mo max."
    : 'JPG, PNG, WEBP ou GIF, 5 Mo maximum.';
  form.querySelector('.form-errors')?.remove();
}

function ouvrirAjout() {
  definirMode('ajouter');
  champ('iddestination').value = '';
  ['nomdestination', 'prix', 'categorie', 'description'].forEach(n => { champ(n).value = ''; });
  champ('statut').value = 'active';
  imageInput.value = '';
  preview?.replaceChildren();
  choisirVille('', '');
  modal.showModal();
}

function ouvrirModification(carte) {
  const d = carte.dataset;
  definirMode('modifier');
  champ('iddestination').value = d.id;
  champ('nomdestination').value = d.nom;
  champ('prix').value = d.prix;
  champ('categorie').value = d.categorie;
  champ('description').value = d.description;
  champ('statut').value = d.statut;
  imageInput.value = '';
  afficherApercu(d.image, 'Image actuelle');
  choisirVille(d.pays, d.idville);
  modal.showModal();
}

document.querySelector('#add-item')?.addEventListener('click', ouvrirAjout);

document.addEventListener('click', event => {
  const editButton = event.target.closest('.edit-item');
  if (editButton) {
    ouvrirModification(editButton.closest('.destination-card'));
  }
});

// ===== Suppression : confirmation avant envoi =====
document.querySelectorAll('.delete-form').forEach(f => {
  f.addEventListener('submit', event => {
    if (!confirm(`Supprimer « ${f.dataset.nom} » ? Cette action est définitive.`)) {
      event.preventDefault();
    }
  });
});

// ===== Envoi du formulaire =====
form?.addEventListener('submit', event => {
  if (!paysSelect?.value || !villeSelect?.value) {
    event.preventDefault();
    alert('Choisissez un pays et une ville.');
  }
});

// ===== Au chargement =====
filtrerVilles();

// Si le serveur a renvoyé des erreurs : on rouvre la modale dans le bon mode,
// avec le pays et la ville qui avaient été choisis
if (modal?.hasAttribute('data-open')) {
  definirMode(champ('action').value);
  choisirVille(form.dataset.pays, form.dataset.ville);
  modal.showModal();
}