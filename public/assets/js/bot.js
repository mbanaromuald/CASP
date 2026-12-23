// Assistant CASP Bot (API Anthropic via le serveur) — réponses citant leurs sources.
import { consent, openConsent } from './intro.js';
const C = window.CASP, I = C.i || {};
export function initBot() {
  const fab = document.getElementById('bot-fab'), box = document.getElementById('bot'); if (!fab || !box) return;
  const log = document.getElementById('bot-log'), form = document.getElementById('bot-form'), q = document.getElementById('bot-q');
  const hist = []; let greeted = false;
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const add = (cls, html) => { const d = document.createElement('div'); d.className = 'm ' + cls; d.innerHTML = html; log.appendChild(d); log.scrollTop = log.scrollHeight; return d; };
  const open = (v) => { box.hidden = !v; fab.setAttribute('aria-expanded', v); if (v) { if (!greeted) { greeted = true; add('a', esc(I.botHello)); } q.focus(); } };
  // l'assistant est un espace participatif : il suppose l'acceptation des conditions d'utilisation
  fab.addEventListener('click', () => { if (box.hidden && !(consent() || {}).terms) { openConsent(); return; } open(box.hidden); });
  document.getElementById('bot-x').addEventListener('click', () => open(false));
  addEventListener('keydown', (e) => { if (e.key === 'Escape' && !box.hidden) open(false); });
  form.addEventListener('submit', async (e) => {
    e.preventDefault(); const text = q.value.trim(); if (!text) return; q.value = '';
    add('u', esc(text)); const wait = add('a', esc(I.botWait));
    try {
      const r = await fetch(C.base + '/api/v1/ai/chat', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf, Accept: 'application/json' }, body: JSON.stringify({ q: text, history: hist.slice(-6) }) });
      const j = await r.json();
      if (!r.ok) throw new Error((j.error && j.error.message) || 'err');
      hist.push({ role: 'user', text }, { role: 'assistant', text: j.text });
      const src = (j.sources || []).slice(0, 3).map((s) => `<a href="${esc(s.url)}">${esc(s.title)}</a>`).join(' · ');
      wait.innerHTML = esc(j.text).replace(/\n/g, '<br>') + (src ? `<small>${esc(I.sources)} : ${src}</small>` : '');
    } catch (err) { wait.textContent = err.message && err.message !== 'err' ? err.message : I.botErr; }
    log.scrollTop = log.scrollHeight;
  });
}
