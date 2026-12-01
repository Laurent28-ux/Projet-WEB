const CARNETS = window.CARNETS || {};
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
const PANELS = ['reservations', 'documents', 'voyageurs', 'paiements', 'profil', 'aide'];

function toast(msg) { const t = $('#toast'); t.textContent = msg; t.classList.add('on'); clearTimeout(t._t); t._t = setTimeout(() => t.classList.remove('on'), 3200); }

function show(id) {
  if (!PANELS.includes(id)) id = 'reservations';
  $$('.panel').forEach(p => p.hidden = p.id !== 'p-' + id);
  $$('.side button[data-go]').forEach(b => b.classList.toggle('on', b.dataset.go === id));
  history.replaceState(null, '', '#' + id);
  if (scrollY > 200) scrollTo({ top: 0, behavior: calme ? 'auto' : 'smooth' });
}
$$('[data-go]').forEach(b => b.addEventListener('click', () => show(b.dataset.go)));
show(location.hash.slice(1));

function onglet(w) {
  let n = 0;
  $$('.resa').forEach(c => { const ok = c.dataset.when === w; c.hidden = !ok; if (ok) n++; });
  $$('[data-tab]').forEach(b => b.classList.toggle('on', b.dataset.tab === w));
  $('#vide').hidden = n > 0;
}
$$('[data-tab]').forEach(b => b.addEventListener('click', () => onglet(b.dataset.tab)));
onglet('avenir');

function carnet(id) {
  const c = CARNETS[id]; if (!c) return;
  $('#c-titre').textContent = c.titre;
  $('#c-sous').textContent = c.ref + (c.dest ? ' · ' + c.dest : '') + ' · ' + c.quand;
  const tl = $('#c-steps'); tl.replaceChildren();
  if (!c.steps.length) { tl.textContent = 'Le programme détaillé sera disponible prochainement.'; }
  c.steps.forEach(s => {
    const d = document.createElement('div'); d.className = 'st';
    const b = document.createElement('b'); b.textContent = s.nom;
    const q = document.createElement('small'); q.textContent = s.quand + (s.detail ? ' · ' + s.detail : '');
    d.append(b, q); tl.append(d);
  });
  const p = $('#c-prog'); p.hidden = !c.programme; p.textContent = c.programme;
  $('#carnet').showModal();
}
$$('[data-carnet]').forEach(b => b.addEventListener('click', () => carnet(b.dataset.carnet)));
$$('[data-annuler]').forEach(b => b.addEventListener('click', () => { $('#a-id').value = b.dataset.annuler; $('#a-ref').textContent = b.dataset.ref; $('#annul').showModal(); }));
$$('[data-confirmer]').forEach(b => b.addEventListener('click', () => { $('#cf-id').value = b.dataset.confirmer; $('#cf-ref').textContent = b.dataset.ref; $('#cf-montant').textContent = b.dataset.montant; $('#confirm').showModal(); }));
$$('[data-soon]').forEach(b => b.addEventListener('click', () => { toast('Pour modifier ce voyage, contactez un conseiller via « Aide et contact ».'); show('aide'); }));
$$('dialog').forEach(d => {
  d.addEventListener('click', e => { if (e.target === d) d.close(); });
  $$('[data-close]', d).forEach(b => b.addEventListener('click', () => d.close()));
});

$$('[data-count]').forEach(el => {
  const to = +el.dataset.count;
  if (calme || !to) { el.textContent = to; return; }
  const t0 = performance.now();
  (function step(t) { const k = Math.min(1, (t - t0) / 1100); el.textContent = Math.round(to * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(step); })(t0);
});
$$('.bar i').forEach(i => setTimeout(() => i.style.width = i.dataset.w + '%', 250));

const io = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } }), { threshold: .12 });
$$('.rv').forEach((el, i) => { el.style.setProperty('--d', Math.min(i, 6) * 70 + 'ms'); io.observe(el); });

if ($('#toast').dataset.flash) toast($('#toast').dataset.flash);
