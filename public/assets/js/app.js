import { sound } from './sound.js';
import { initCursor } from './cursor.js';
import { initLive, toast } from './live.js';
import { initBot } from './bot.js';
import { initFx } from './fx.js';
import { initIntro } from './intro.js';

const C = window.CASP, I = C.i || {};
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const root = document.documentElement;
const store = { get: (k, d) => { try { const v = localStorage.getItem(k); return v === null ? d : v; } catch (e) { return d; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} } };
const motionOff = () => root.getAttribute('data-motion') === 'off' || matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- thème, son, menu, recherche ---------- */
$('#btn-theme')?.addEventListener('click', () => { const t = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'; root.setAttribute('data-theme', t); store.set('casp_theme', t); sound.tick(); });
const sb = $('#btn-sound');
const syncSound = () => { if (sb) { sb.setAttribute('aria-pressed', sound.enabled); sb.setAttribute('aria-label', sound.enabled ? I.soundOff : I.soundOn); sb.textContent = sound.enabled ? '♪' : '♪̸'; } };
sb?.addEventListener('click', () => { sound.toggle(); syncSound(); });
document.addEventListener('casp:sound', syncSound); syncSound();

const menu = $('#menu'), bm = $('#btn-menu');
const setMenu = (v) => { menu.hidden = !v; bm.setAttribute('aria-expanded', v); document.body.style.overflow = v ? 'hidden' : ''; if (v) sound.swoosh(); };
bm?.addEventListener('click', () => setMenu(menu.hidden));
menu?.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
addEventListener('keydown', (e) => { if (e.key === 'Escape') { if (menu && !menu.hidden) setMenu(false); const sp = $('#search'); if (sp && !sp.hidden) sp.hidden = true; } });

const sp = $('#search'), sq = $('#search-q'), sr = $('#search-res');
$('#btn-search')?.addEventListener('click', () => { sp.hidden = !sp.hidden; if (!sp.hidden) sq.focus(); });
let sT = 0;
sq?.addEventListener('input', () => {
  clearTimeout(sT);
  sT = setTimeout(async () => {
    const q = sq.value.trim(); if (q.length < 2) { sr.innerHTML = ''; return; }
    try { const r = await (await fetch(C.base + '/api/v1/search?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })).json();
      sr.innerHTML = (r.results || []).map((x) => `<li><a href="${x.url}">${x.title.replace(/</g, '&lt;')}</a><small>${x.type}</small></li>`).join('') || '<li class="muted">—</li>'; } catch (e) {}
  }, 250);
});

/* ---------- options : économie de données, animations ---------- */
const os = $('#opt-saver'), om = $('#opt-motion');
if (os) { os.checked = root.getAttribute('data-saver') === '1'; os.addEventListener('change', () => { store.set('casp_ds', os.checked ? '1' : '0'); root.setAttribute('data-saver', os.checked ? '1' : '0'); }); }
if (om) { om.checked = root.getAttribute('data-motion') === 'off'; om.addEventListener('change', () => { store.set('casp_motion', om.checked ? '0' : '1'); root.setAttribute('data-motion', om.checked ? 'off' : ''); if (om.checked) root.classList.remove('has-cursor'); }); }

/* ---------- animations : révélation, titres, compteurs, parallaxe ---------- */
function setupAnim() {
  $$('.sec-head,.champ,.ed-card,.news-card,.proj,.c-card,.timeline li,.tbl,.facts,.phases li').forEach((el) => el.setAttribute('data-anim', ''));
  const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' });
  $$('[data-anim]').forEach((el) => io.observe(el));
  $$('[data-split] span').forEach((s, i) => {
    if (motionOff()) return;
    s.animate([{ transform: 'translateY(60%) rotate(3deg)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 800, delay: 120 + i * 140, easing: 'cubic-bezier(.2,.8,.2,1)', fill: 'backwards' });
  });
  const cio = new IntersectionObserver((es) => es.forEach((e) => {
    if (!e.isIntersecting) return; cio.unobserve(e.target);
    const el = e.target, to = parseInt(el.dataset.count, 10) || 0, suf = el.dataset.suffix || '';
    if (motionOff()) { el.textContent = to.toLocaleString() + suf; return; }
    const t0 = performance.now(), dur = 1400;
    const step = (t) => { const p = Math.min(1, (t - t0) / dur), v = Math.round(to * (1 - Math.pow(1 - p, 3))); el.textContent = v.toLocaleString() + (p === 1 ? suf : ''); if (p < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step);
  }), { threshold: 0.5 });
  $$('[data-count]').forEach((el) => cio.observe(el));
  const pen = $('.hero-pen.logo-dark'), pen2 = $('.hero-pen.logo-light');
  if ((pen || pen2) && !motionOff()) addEventListener('scroll', () => { const y = Math.min(300, scrollY * 0.25); root.style.setProperty('--py', y + 'px'); document.querySelectorAll('.hero-pen').forEach((p) => { p.style.setProperty('--py', y + 'px'); }); }, { passive: true });
}
setupAnim();
initFx(motionOff);

/* ---------- formulaires AJAX (newsletter, contact, candidatures, pronostics) ---------- */
$$('form[data-ajax], #nl-form').forEach((f) => f.addEventListener('submit', async (e) => {
  e.preventDefault();
  const msg = $('.form-msg, .nl-msg', f), btn = $('button[type=submit]', f);
  if (btn) btn.disabled = true;
  try {
    const r = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json', 'X-Requested-With': 'fetch', 'X-CSRF-Token': C.csrf } });
    const j = await r.json().catch(() => ({}));
    if (msg) { msg.textContent = j.message || (r.ok ? I.sent : I.err); msg.classList.toggle('err', !r.ok); }
    if (r.ok) { f.reset(); sound.snap(); }
  } catch (err) { if (msg) { msg.textContent = I.err; msg.classList.add('err'); } }
  if (btn) btn.disabled = false;
}));

/* ---------- partage, pays suivi, favoris du programme ---------- */
$$('[data-share]').forEach((b) => b.addEventListener('click', async () => { try { if (navigator.share) await navigator.share({ title: b.dataset.share, url: location.href }); else { await navigator.clipboard.writeText(location.href); toast(I.sent); } } catch (e) {} }));
$$('[data-mycountry]').forEach((b) => { const iso = b.dataset.mycountry; const upd = () => b.setAttribute('aria-pressed', store.get('casp_country') === iso); upd(); b.addEventListener('click', () => { store.set('casp_country', store.get('casp_country') === iso ? '' : iso); upd(); toast(I.sent); }); });
const favs = new Set(JSON.parse(store.get('casp_favs', '[]')));
$$('[data-fav]').forEach((b) => { const id = b.dataset.fav; const upd = () => { b.setAttribute('aria-pressed', favs.has(id)); b.textContent = favs.has(id) ? '★' : '☆'; }; upd(); b.addEventListener('click', () => { favs.has(id) ? favs.delete(id) : favs.add(id); store.set('casp_favs', JSON.stringify([...favs])); upd(); }); });
$$('time[data-utc]').forEach((t) => { const d = new Date(t.dataset.utc.replace(' ', 'T') + 'Z'); if (!isNaN(d)) t.textContent = d.toLocaleString(C.lang, { hour: '2-digit', minute: '2-digit', day: '2-digit', month: 'short' }); });
$$('.sched-row time').forEach((t) => { const d = new Date(t.dataset.utc.replace(' ', 'T') + 'Z'); if (!isNaN(d)) t.textContent = d.toLocaleTimeString(C.lang, { hour: '2-digit', minute: '2-digit' }); });

/* ---------- PWA : service worker, installation, notifications ---------- */
let deferred = null;
const bi = $('#btn-install');
addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferred = e; if (bi) bi.hidden = false; });
bi?.addEventListener('click', async () => { if (!deferred) return; deferred.prompt(); await deferred.userChoice; deferred = null; bi.hidden = true; });
addEventListener('appinstalled', () => { if (bi) bi.hidden = true; });
const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent) && !navigator.standalone;
if (bi && isIos) { bi.hidden = false; bi.addEventListener('click', () => toast('Safari → Partager → Sur l’écran d’accueil')); }

let swReg = null;
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register(C.base + '/sw.js', { scope: (C.base || '') + '/' }).then((reg) => {
    swReg = reg; initPush();
    reg.addEventListener('updatefound', () => { const nw = reg.installing; nw && nw.addEventListener('statechange', () => { if (nw.state === 'installed' && navigator.serviceWorker.controller) { const t = $('#toast'); t.innerHTML = ''; const b = document.createElement('button'); b.className = 'btn sm'; b.textContent = I.reload; b.onclick = () => { if (!/\/direct/.test(location.pathname)) location.reload(); else toast(I.newv); }; t.append(I.newv + ' '); t.append(b); t.hidden = false; } }); });
  }).catch(() => {});
}
const b64 = (s) => { const p = '='.repeat((4 - s.length % 4) % 4); const r = atob((s + p).replace(/-/g, '+').replace(/_/g, '/')); return Uint8Array.from([...r].map((c) => c.charCodeAt(0))); };
async function initPush() {
  const btns = ['#btn-push', '#btn-push2'].map((s) => $(s)).filter(Boolean);
  if (!btns.length || !('PushManager' in window) || !C.vapid || !swReg) return;
  const sub = await swReg.pushManager.getSubscription();
  const set = (on) => btns.forEach((b) => { b.hidden = false; b.textContent = on ? I.pushOff : (document.documentElement.lang === 'fr' ? 'Activer les notifications du direct' : 'Enable live notifications'); b.dataset.on = on ? '1' : ''; });
  set(!!sub);
  btns.forEach((b) => b.addEventListener('click', async () => {
    try {
      const cur = await swReg.pushManager.getSubscription();
      if (cur) { await fetch(C.base + '/api/v1/push/unsubscribe', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf }, body: JSON.stringify({ endpoint: cur.endpoint }) }); await cur.unsubscribe(); set(false); toast(I.pushOff); return; }
      const perm = await Notification.requestPermission();
      if (perm !== 'granted') { toast(I.pushDenied); return; }
      const s = await swReg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(C.vapid) });
      await fetch(C.base + '/api/v1/push/subscribe', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf }, body: JSON.stringify({ endpoint: s.endpoint, country: store.get('casp_country', ''), types: ['turn', 'result', 'final', 'news'] }) });
      set(true); toast(I.pushOn);
    } catch (e) { toast(I.err); }
  }));
}

/* ---------- invitation sonore (une seule fois) ---------- */
if (!sound.enabled && store.get('casp_sound_asked') !== '1' && matchMedia('(pointer: fine)').matches) {
  setTimeout(() => {
    const t = $('#toast'); if (!t) return; t.innerHTML = ''; t.append(I.soundOn + ' ');
    const y = document.createElement('button'); y.className = 'btn sm'; y.textContent = '♪'; y.onclick = () => { sound.set(true); syncSound(); t.hidden = true; };
    t.append(y); t.hidden = false; store.set('casp_sound_asked', '1'); setTimeout(() => { t.hidden = true; }, 7000);
  }, 4000);
}

if (C.cursor && !motionOff()) initCursor();
initIntro();
initBot();
initLive();
