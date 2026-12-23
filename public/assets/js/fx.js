/* CASP — effets visuels : slides d'accueil, barre de lecture, en-tête dynamique, apparitions décalées, inclinaison des cartes, parallaxe du héros */
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const rtl = () => document.documentElement.dir === 'rtl';
const isOpen = (id) => { const el = document.getElementById(id); return !!el && !el.hidden; };

/* ---------- slides de messages (page d'accueil) ---------- */
function slides(motionOff) {
  const box = document.querySelector('[data-slides]'); if (!box) return;
  const items = $$('.slide', box), dots = $$('.slides-dots button', box), track = box.querySelector('.slides-track');
  const bar = box.querySelector('.slides-bar'), pb = box.querySelector('[data-act=pause]');
  if (!items.length) return;
  // découpe en mots pour l'apparition mot à mot
  items.forEach((s) => { const p = s.querySelector('p'); const words = p.textContent.trim().split(/\s+/); p.textContent = ''; words.forEach((w, i) => { const sp = document.createElement('span'); sp.textContent = w; sp.style.setProperty('--i', i); p.append(sp, ' '); }); });
  let cur = 0, playing = !motionOff();
  if (!playing) box.classList.add('static');
  const restart = () => { if (!bar) return; bar.classList.remove('run'); void bar.offsetWidth; if (playing) bar.classList.add('run'); };
  const go = (n) => {
    cur = (n + items.length) % items.length;
    items.forEach((s, i) => { const on = i === cur; s.classList.toggle('on', on); if (on) s.removeAttribute('aria-hidden'); else s.setAttribute('aria-hidden', 'true'); s.inert = !on; });
    dots.forEach((d, i) => { if (i === cur) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
    restart();
  };
  const setPlay = (v) => {
    playing = v; box.classList.toggle('paused', !v);
    if (pb) { pb.setAttribute('aria-pressed', String(!v)); pb.setAttribute('aria-label', v ? pb.dataset.pause : pb.dataset.play); pb.textContent = v ? '❚❚' : '▶'; }
    track.setAttribute('aria-live', v ? 'off' : 'polite');
    restart();
  };
  bar?.addEventListener('animationend', () => { if (playing) go(cur + 1); });
  box.addEventListener('click', (e) => {
    const b = e.target.closest('button'); if (!b) return;
    const act = b.dataset.act;
    if (act === 'prev') go(cur - 1); else if (act === 'next') go(cur + 1); else if (act === 'pause') setPlay(!playing);
    else if (dots.includes(b)) go(dots.indexOf(b));
  });
  box.addEventListener('keydown', (e) => {
    if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
    const fwd = (e.key === 'ArrowRight') !== rtl(); go(cur + (fwd ? 1 : -1)); e.preventDefault();
  });
  let x0 = null;
  box.addEventListener('pointerdown', (e) => { x0 = e.clientX; });
  box.addEventListener('pointerup', (e) => { if (x0 === null) return; const dx = e.clientX - x0; x0 = null; if (Math.abs(dx) < 50) return; go(cur + ((dx < 0) !== rtl() ? 1 : -1)); });
  track.setAttribute('aria-live', playing ? 'off' : 'polite');
  go(0);
}

/* ---------- barre de progression de lecture ---------- */
function progress() {
  const b = document.createElement('div'); b.className = 'scroll-progress'; b.setAttribute('aria-hidden', 'true'); document.body.append(b);
  let raf = 0;
  const upd = () => { raf = 0; const h = document.documentElement.scrollHeight - innerHeight; b.style.transform = `scaleX(${h > 0 ? Math.min(1, scrollY / h) : 0})`; };
  addEventListener('scroll', () => { if (!raf) raf = requestAnimationFrame(upd); }, { passive: true });
  addEventListener('resize', upd, { passive: true }); upd();
}

/* ---------- en-tête : se masque en descendant, revient en remontant ---------- */
function header() {
  const top = document.getElementById('top'); if (!top) return;
  let last = scrollY;
  const upd = () => {
    const y = scrollY, busy = isOpen('menu') || isOpen('search') || isOpen('ticker') || top.contains(document.activeElement);
    top.classList.toggle('scrolled', y > 40);
    top.classList.toggle('hide', !busy && y > last + 2 && y > 320);
    if (y < last - 2 || busy) top.classList.remove('hide');
    last = y;
  };
  addEventListener('scroll', upd, { passive: true }); upd();
}

/* ---------- apparitions décalées dans une même grille ---------- */
function stagger() {
  const seen = new Map();
  $$('[data-anim]').forEach((el) => {
    const p = el.parentElement, i = seen.get(p) || 0; seen.set(p, i + 1);
    if (!i) return;
    el.style.setProperty('--d', Math.min(i, 8) * 70 + 'ms');
    el.addEventListener('transitionend', () => el.style.removeProperty('--d'), { once: true });
  });
}

/* ---------- cartes : inclinaison 3D et reflet qui suit le pointeur ---------- */
function tilt() {
  $$('.champ,.ed-card,.proj,.c-card,.news-card a').forEach((el) => {
    el.addEventListener('pointermove', (e) => {
      const r = el.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      el.style.setProperty('--rx', ((0.5 - y) * 8).toFixed(2) + 'deg'); el.style.setProperty('--ry', ((x - 0.5) * 10).toFixed(2) + 'deg');
      el.style.setProperty('--mx', (x * 100).toFixed(1) + '%'); el.style.setProperty('--my', (y * 100).toFixed(1) + '%');
      el.classList.add('tilt');
    });
    el.addEventListener('pointerleave', () => el.classList.remove('tilt'));
  });
}

/* ---------- héros : la plume suit légèrement le pointeur ---------- */
function heroPointer() {
  const hero = document.querySelector('.hero'); if (!hero) return;
  hero.addEventListener('pointermove', (e) => {
    const x = e.clientX / innerWidth - 0.5, y = e.clientY / innerHeight - 0.5;
    hero.style.setProperty('--hx', (x * -36).toFixed(1) + 'px'); hero.style.setProperty('--hy', (y * -24).toFixed(1) + 'px');
  });
}

export function initFx(motionOff) {
  const saver = document.documentElement.getAttribute('data-saver') === '1';
  slides(motionOff);
  progress();
  header();
  if (motionOff() || saver) return;
  stagger();
  if (matchMedia('(pointer: fine)').matches) { tilt(); heroPointer(); }
}
