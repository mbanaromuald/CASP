// Curseur « plume et encre » : plume d'oie (logo), traînée d'encre à trame de gravure, éclaboussures, sons.
import { sound } from './sound.js';

export function initCursor() {
  const root = document.documentElement;
  const canvas = document.getElementById('ink');
  const pen = document.getElementById('pen');
  if (!canvas || !pen) return;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches || root.getAttribute('data-motion') === 'off';
  const fine = matchMedia('(pointer: fine)').matches;
  const ctx = canvas.getContext('2d');
  let W = 0, H = 0, dpr = 1;
  const resize = () => { dpr = Math.min(2, window.devicePixelRatio || 1); W = innerWidth; H = innerHeight; canvas.width = W * dpr; canvas.height = H * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); };
  resize(); addEventListener('resize', resize);

  let ink = '#f5f2ed';
  const readInk = () => { ink = getComputedStyle(root).getPropertyValue('--ink').trim() || ink; };
  readInk(); new MutationObserver(readInk).observe(root, { attributes: true, attributeFilter: ['data-theme'] });

  const pts = [], drops = [], rings = [];
  const TRAIL_MS = 650, MAX = 26;
  let x = -100, y = -100, lx = -100, ly = -100, lastMove = 0, running = false, idle = false;
  const label = pen.querySelector('span');
  const I = (window.CASP && window.CASP.i) || {};

  function labelFor(el) {
    if (!el) return null;
    const c = el.closest('[data-cursor],a,button,summary,[role=button],iframe,.player,input,textarea,select');
    if (!c) return null;
    if (c.matches('input,textarea,select')) return { text: true };
    const dc = c.getAttribute('data-cursor');
    if (dc) return { l: dc };
    if (c.matches('.news-card a,.news-card a *')) return { l: I.read || 'READ' };
    if (c.matches('.player,iframe,.video')) return { l: I.watch || 'WATCH' };
    if (c.matches('.champ,.c-card,.ed-card,.proj,.timeline a')) return { l: I.watch || 'VOIR' };
    return { l: I.slam || 'SLAM' };
  }

  function start() { if (!running) { running = true; requestAnimationFrame(frame); } }

  function addPoint(px, py, v) {
    pts.push({ x: px, y: py, w: Math.max(1.2, Math.min(11, v * 0.32)), t: performance.now() });
    if (pts.length > MAX) pts.shift();
  }

  addEventListener('pointermove', (e) => {
    if (e.pointerType === 'touch') return;
    x = e.clientX; y = e.clientY;
    const v = Math.hypot(x - lx, y - ly);
    lx = x; ly = y; lastMove = performance.now();
    if (idle) { idle = false; pen.classList.remove('idle'); }
    if (!reduced) { addPoint(x, y, v); sound.scratch(v); }
    pen.style.transform = `translate3d(${x}px,${y}px,0)`;
    const L = labelFor(e.target);
    pen.classList.toggle('text', !!(L && L.text));
    const isLink = !!(L && L.l);
    if (isLink !== pen.classList.contains('link')) { pen.classList.toggle('link', isLink); if (isLink) sound.tick(); }
    if (isLink && label) label.textContent = L.l;
    start();
  }, { passive: true });

  function splash(px, py, strong) {
    if (!reduced) {
      for (let i = 0; i < (strong ? 12 : 8); i++) {
        const a = Math.random() * Math.PI * 2, s = 1.5 + Math.random() * (strong ? 5 : 3.5);
        drops.push({ x: px, y: py, vx: Math.cos(a) * s, vy: Math.sin(a) * s - 1, r: 1.5 + Math.random() * 3.2, t: performance.now() });
      }
      rings.push({ x: px, y: py, t: performance.now() });
      start();
    }
    sound.snap();
  }
  addEventListener('pointerdown', (e) => { sound.unlock(); splash(e.clientX, e.clientY, e.pointerType === 'touch'); }, { passive: true });
  document.addEventListener('casp:reveal', () => { for (let i = 0; i < 40; i++) splash(Math.random() * W, Math.random() * H * 0.6, true); });

  function frame(now) {
    ctx.clearRect(0, 0, W, H);
    ctx.fillStyle = ink; ctx.strokeStyle = ink; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
    // traînée : segments dont l'épaisseur et l'opacité décroissent avec l'âge
    for (let i = 1; i < pts.length; i++) {
      const a = pts[i - 1], b = pts[i], age = (now - b.t) / TRAIL_MS;
      if (age >= 1) continue;
      ctx.globalAlpha = (1 - age) * 0.95; ctx.lineWidth = b.w * (1 - age * 0.8);
      ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
    }
    for (let i = drops.length - 1; i >= 0; i--) {
      const d = drops[i], age = (now - d.t) / 700;
      if (age >= 1) { drops.splice(i, 1); continue; }
      d.x += d.vx; d.y += d.vy; d.vy += 0.18; d.vx *= 0.98;
      ctx.globalAlpha = 1 - age; ctx.beginPath(); ctx.arc(d.x, d.y, d.r * (1 - age * 0.5), 0, 6.283); ctx.fill();
    }
    for (let i = rings.length - 1; i >= 0; i--) {
      const r = rings[i], age = (now - r.t) / 500;
      if (age >= 1) { rings.splice(i, 1); continue; }
      ctx.globalAlpha = (1 - age) * 0.8; ctx.lineWidth = 2; ctx.beginPath(); ctx.arc(r.x, r.y, 8 + age * 46, 0, 6.283); ctx.stroke();
    }
    ctx.globalAlpha = 1;
    // plume immobile → se redresse ; goutte d'encre à la pointe
    if (!idle && now - lastMove > 800 && fine) { idle = true; pen.classList.add('idle'); }
    if (idle && !reduced) { ctx.globalAlpha = 0.9; ctx.beginPath(); ctx.arc(x, y + 3 + ((now / 900) % 1) * 8, 2.2 + ((now / 900) % 1) * 1.4, 0, 6.283); ctx.fill(); ctx.globalAlpha = 1; }
    const alive = pts.length && now - pts[pts.length - 1].t < TRAIL_MS || drops.length || rings.length || idle;
    if (alive || (fine && now - lastMove < 5000)) requestAnimationFrame(frame); else { running = false; ctx.clearRect(0, 0, W, H); }
  }

  if (fine) { root.classList.add('has-cursor'); }
  else { pen.style.display = 'none'; } // tactile : ondes d'encre sous le doigt uniquement
}
