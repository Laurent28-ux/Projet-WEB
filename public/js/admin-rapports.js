// Affiche les champs de dates seulement pour la période personnalisée
const selectPeriode = document.getElementById('rapport-periode');
const champsPerso = document.querySelectorAll('.rapport-perso');

function majPeriode() {
  const perso = selectPeriode.value === 'perso';
  champsPerso.forEach(champ => {
    champ.hidden = !perso;
    champ.querySelector('input').required = perso;
  });
}

selectPeriode?.addEventListener('change', () => {
  majPeriode();
  // Les périodes prédéfinies s'appliquent tout de suite ; la période personnalisée attend les dates
  if (selectPeriode.value !== 'perso') {
    selectPeriode.form.submit();
  }
});

majPeriode();