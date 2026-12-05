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
  if (noItems) noItems.hidden = count > 0 || items.length === 0;
}
search?.addEventListener('input', applyFilters);
filter?.addEventListener('change', applyFilters);

// ===== Éléments de la modale =====
const modal = document.querySelector('#catalog-modal');
const form = document.querySelector('#catalog-form');
const titre = document.getElementById('modal-title');
const boutonEnvoyer = document.getElementById('submit-button');
const mediasInput = document.getElementById('medias-input');
const imageHint = document.getElementById('image-hint');
const existants = document.getElementById('medias-existants');
const apercu = document.getElementById('media-preview');

// Accès à un champ du formulaire par son nom
function champ(nom) {
  const element = form?.elements[nom];
  if (!element) {
    console.error(`Champ introuvable dans le formulaire : « ${nom} ».`);
  }
  return element || { value: '', required: false, min: '' };
}

modal?.querySelector('.modal-close')?.addEventListener('click', () => modal.close());
modal?.querySelector('.modal-cancel')?.addEventListener('click', () => modal.close());

// ===== Médias : vignettes =====
function vignette(src, type, legende) {
  const figure = document.createElement('figure');
  figure.dataset.type = type;

  let media;
  if (type === 'video') {
    media = document.createElement('video');
    media.src = src;
    media.muted = true;
    media.controls = true;
    media.preload = 'metadata';
  } else {
    media = document.createElement('img');
    media.src = src;
    media.alt = legende;
  }

  const caption = document.createElement('figcaption');
  caption.textContent = legende;
  figure.append(media, caption);
  return figure;
}

// Bouton « image principale » (pas pour les vidéos)
function choixPrincipale(figure, valeur, estImage, coche) {
  const label = document.createElement('label');
  label.className = 'media-choice';

  if (!estImage) {
    label.textContent = 'Vidéo';
    figure.append(label);
    return;
  }

  const radio = document.createElement('input');
  radio.type = 'radio';
  radio.name = 'principale';
  radio.value = valeur;
  radio.checked = coche;
  label.append(radio, ' Image principale');
  figure.append(label);
}

// Médias déjà enregistrés (mode modification)
function afficherMediasExistants(medias) {
  existants.replaceChildren();
  medias.forEach(m => {
    const figure = vignette(m.chemin, m.type, m.chemin.split('/').pop());
    choixPrincipale(figure, `existant:${m.id}`, m.type === 'image', m.principale);

    const label = document.createElement('label');
    label.className = 'media-choice';
    const caseSupprimer = document.createElement('input');
    caseSupprimer.type = 'checkbox';
    caseSupprimer.name = 'supprimer[]';
    caseSupprimer.value = m.id;
    label.append(caseSupprimer, ' Supprimer');
    figure.append(label);

    existants.append(figure);
  });
}

// Fichiers qui viennent d'être choisis
function afficherApercus() {
  apercu.replaceChildren();
  [...mediasInput.files].forEach((file, i) => {
    const type = file.type.startsWith('video/') ? 'video'
      : file.type.startsWith('image/') ? 'image' : null;
    if (!type) return;

    const figure = vignette(URL.createObjectURL(file), type, file.name);
    // Si aucune image principale n'est cochée, la première image l'est
    const aucunePrincipale = !form.querySelector('input[name="principale"]:checked');
    choixPrincipale(figure, `nouveau:${i}`, type === 'image', aucunePrincipale);
    apercu.append(figure);
  });
}
mediasInput?.addEventListener('change', afficherApercus);

function lireMedias(carte) {
  try {
    return JSON.parse(carte.dataset.medias || '[]');
  } catch {
    return [];
  }
}

function nombreImagesRestantes() {
  const existantes = [...existants.querySelectorAll('figure[data-type="image"]')]
    .filter(f => !f.querySelector('input[type="checkbox"]').checked).length;
  const nouvelles = [...mediasInput.files].filter(f => f.type.startsWith('image/')).length;
  return existantes + nouvelles;
}

// ===== Modes ajout / modification =====
function definirMode(mode) {
  const modif = mode === 'modifier';
  champ('action').value = mode;
  titre.textContent = modif ? 'Modifier le voyage' : 'Ajouter un voyage';
  boutonEnvoyer.textContent = modif ? 'Enregistrer les modifications' : 'Enregistrer';
  mediasInput.required = !modif;
  imageHint.textContent = modif
    ? 'Ajoutez de nouveaux fichiers, ou cochez « Supprimer » sur ceux dont vous ne voulez plus.'
    : "Images (JPG, PNG, WEBP, GIF · 5 Mo max) et vidéos (MP4, WEBM · 50 Mo max). Cochez l'image principale.";
}

function ouvrirAjout() {
  definirMode('ajouter');
  form.querySelector('.form-errors')?.remove();
  champ('idprestation').value = '';
  ['titre', 'prix', 'date_depart', 'date_retour', 'nombre_voyageurs',
   'description', 'programme'].forEach(n => { champ(n).value = ''; });
  champ('iddestination').value = '';
  champ('statut').value = 'publie';
  mediasInput.value = '';
  existants.replaceChildren();
  apercu.replaceChildren();
  modal.showModal();
}

function ouvrirModification(carte) {
  const d = carte.dataset;
  definirMode('modifier');
  form.querySelector('.form-errors')?.remove();
  champ('idprestation').value = d.id;
  champ('titre').value = d.titre;
  champ('iddestination').value = d.destination;
  champ('prix').value = d.prix;
  champ('date_depart').value = d.depart;
  champ('date_retour').value = d.retour;
  champ('nombre_voyageurs').value = d.voyageurs;
  champ('statut').value = d.statut;
  champ('description').value = d.description;
  champ('programme').value = d.programme;
  mediasInput.value = '';
  apercu.replaceChildren();
  afficherMediasExistants(lireMedias(carte));
  modal.showModal();
}

document.querySelector('#add-item')?.addEventListener('click', ouvrirAjout);

document.addEventListener('click', event => {
  const editButton = event.target.closest('.edit-item');
  if (editButton) {
    ouvrirModification(editButton.closest('.package-card'));
  }
});

// ===== Confort de saisie =====
form?.elements['date_depart']?.addEventListener('change', () => {
  const depart = champ('date_depart').value;
  champ('date_retour').min = depart;
  if (!champ('date_retour').value) {
    champ('date_retour').value = depart;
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
  if (champ('date_retour').value < champ('date_depart').value) {
    event.preventDefault();
    alert('La date de retour doit être égale ou postérieure à la date de départ.');
    return;
  }
  if (nombreImagesRestantes() === 0) {
    event.preventDefault();
    alert('Un voyage doit avoir au moins une image (une vidéo seule ne suffit pas).');
  }
});

// ===== Au chargement =====
// Si le serveur a renvoyé des erreurs : on rouvre la modale dans le bon mode
if (modal?.hasAttribute('data-open')) {
  const mode = champ('action').value;
  definirMode(mode);
  if (mode === 'modifier') {
    const carte = document.querySelector(
      `.package-card[data-id="${CSS.escape(champ('idprestation').value)}"]`
    );
    if (carte) afficherMediasExistants(lireMedias(carte));
  }
  modal.showModal();
}