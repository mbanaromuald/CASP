/* CASP — écran de chargement (une fois par session) et choix cookies / conditions d'utilisation */
const root = document.documentElement;
const VERSION = 'v1'; // à incrémenter si les conditions changent : le choix sera redemandé
const COOKIE = 'casp_consent';

/** Choix enregistré : { prefs, terms } ou null si l'internaute n'a pas encore choisi. */
export function consent() {
  const m = document.cookie.match(/(?:^|;\s*)casp_consent=([^;]+)/);
  if (!m) return null;
  const [v, p, t] = decodeURIComponent(m[1]).split('.');
  return v === VERSION ? { prefs: p === 'p1', terms: t === 't1' } : null;
}

function save(prefs, terms) {
  const secure = location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `${COOKIE}=${VERSION}.${prefs ? 'p1' : 'p0'}.${terms ? 't1' : 't0'}; Max-Age=${180 * 86400}; Path=/; SameSite=Lax${secure}`;
  document.dispatchEvent(new CustomEvent('casp:consent', { detail: { prefs, terms } }));
}

const dlg = () => document.getElementById('consent');

export function openConsent() {
  const d = dlg(); if (!d || d.open) return;
  const c = consent();
  d.querySelector('#consent-prefs').checked = !!(c && c.prefs);
  d.querySelector('#consent-terms').checked = !!(c && c.terms);
  if (d.showModal) d.showModal(); else d.setAttribute('open', '');
  d.querySelector('[data-consent=all]')?.focus();
}

function initConsent() {
  const d = dlg(); if (!d) return;
  d.addEventListener('cancel', (e) => { if (!consent()) e.preventDefault(); }); // Échap : un choix reste obligatoire la première fois
  d.addEventListener('click', (e) => {
    const b = e.target.closest('[data-consent]'); if (!b) return;
    const k = b.dataset.consent;
    if (k === 'all') save(true, true);
    else if (k === 'none') save(false, false);
    else save(d.querySelector('#consent-prefs').checked, d.querySelector('#consent-terms').checked);
    d.close ? d.close() : d.removeAttribute('open');
  });
  document.querySelectorAll('[data-consent-open]').forEach((b) => b.addEventListener('click', openConsent));
  if (!consent()) openConsent();
}

/* ---------- écran de chargement ---------- */
export function initIntro() {
  const el = document.getElementById('loader');
  if (!el || root.getAttribute('data-loaded') === '1') { if (el) el.remove(); initConsent(); return; }
  const t0 = performance.now(), minMs = root.getAttribute('data-motion') === 'off' ? 300 : 1800;
  let done = false;
  const finish = () => {
    if (done) return; done = true;
    try { sessionStorage.setItem('casp_loaded', '1'); } catch (e) {}
    const bar = document.getElementById('loader-bar'); if (bar) bar.style.transform = 'scaleX(1)';
    el.classList.add('out');
    setTimeout(() => { el.remove(); initConsent(); }, 750);
  };
  const ready = () => setTimeout(finish, Math.max(0, minMs - (performance.now() - t0)));
  if (document.readyState === 'complete') ready(); else addEventListener('load', ready, { once: true });
  setTimeout(finish, 6000); // ne jamais bloquer l'accès au site
}
