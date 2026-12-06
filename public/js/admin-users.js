// ===== Filtres : recherche (touche Entrée) et listes déroulantes =====
const formFiltres = document.getElementById('form-filtres');
formFiltres?.querySelectorAll('select').forEach(select => {
  select.addEventListener('change', () => formFiltres.requestSubmit());
});

// ===== Modale d'ajout / de modification =====
const modal = document.getElementById('user-modal');
const form = document.getElementById('user-form');
const titre = document.getElementById('user-modal-title');
const boutonEnvoyer = document.getElementById('user-submit');

// Accès à un champ du formulaire par son nom
function champ(nom) {
  const element = form?.elements[nom];
  if (!element) {
    console.error(`Champ introuvable dans le formulaire : « ${nom} ».`);
  }
  return element || { value: '', required: false, placeholder: '' };
}

modal?.querySelector('.modal-close')?.addEventListener('click', () => modal.close());
modal?.querySelector('.modal-cancel')?.addEventListener('click', () => modal.close());

function definirMode(mode) {
  const modif = mode === 'modifier';
  champ('action').value = mode;
  titre.textContent = modif ? "Modifier l'utilisateur" : 'Ajouter un utilisateur';
  boutonEnvoyer.textContent = modif ? 'Enregistrer les modifications' : "Créer l'utilisateur";
  champ('motdepasse').required = !modif;
  champ('motdepasse').placeholder = modif ? 'Laisser vide pour ne pas changer' : '8 caractères minimum';
}

function ouvrirAjout() {
  definirMode('ajouter');
  form.querySelector('.form-errors')?.remove();
  champ('idutilisateur').value = '';
  ['prenom', 'nom', 'email', 'telephone', 'motdepasse', 'preferences']
    .forEach(n => { champ(n).value = ''; });
  champ('role').value = 'client';
  champ('statut').value = 'actif';
  modal.showModal();
}

function ouvrirModification(ligne) {
  const d = ligne.dataset;
  definirMode('modifier');
  form.querySelector('.form-errors')?.remove();
  champ('idutilisateur').value = d.id;
  champ('prenom').value = d.prenom;
  champ('nom').value = d.nom;
  champ('email').value = d.email;
  champ('telephone').value = d.telephone;
  champ('motdepasse').value = '';
  champ('role').value = d.role;
  champ('statut').value = d.statut;
  champ('preferences').value = d.preferences;
  modal.showModal();
}

document.getElementById('open-user-modal')?.addEventListener('click', ouvrirAjout);

document.addEventListener('click', event => {
  const bouton = event.target.closest('.edit-user');
  if (bouton) {
    ouvrirModification(bouton.closest('tr'));
  }
});

// ===== Suppression : confirmation avant envoi =====
document.querySelectorAll('.delete-form').forEach(f => {
  f.addEventListener('submit', event => {
    if (!confirm(`Supprimer le compte de ${f.dataset.nom} ? Cette action est définitive.`)) {
      event.preventDefault();
    }
  });
});

// ===== Si le serveur a renvoyé des erreurs : on rouvre la modale =====
// (le mode et les valeurs sont déjà remplis par PHP)
if (modal?.hasAttribute('data-open')) {
  definirMode(champ('action').value);
  modal.showModal();
}