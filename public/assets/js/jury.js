// Console jury : saisie tactile, enregistrement automatique, file hors-ligne avec synchronisation, verrouillage.
(() => {
  const root = document.getElementById('jury'); if (!root) return;
  const C = window.CASP, csrf = root.dataset.csrf;
  const $ = (s) => document.querySelector(s);
  const Q = 'casp_jury_queue';
  const queue = () => { try { return JSON.parse(localStorage.getItem(Q) || '[]'); } catch (e) { return []; } };
  const saveQ = (q) => { try { localStorage.setItem(Q, JSON.stringify(q)); } catch (e) {} $('#jy-queue').textContent = q.length ? q.length + ' note(s) en attente d’envoi' : ''; };
  let state = null, current = {}, offset = 0, dirty = false, timer = null;
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const mmss = (ms) => { const s = Math.max(0, Math.floor(ms / 1000)); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); };
  const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2));
  const conn = (ok) => { const c = $('#jy-conn'); c.textContent = ok ? 'en ligne' : 'hors ligne'; c.className = 'conn ' + (ok ? 'ok' : 'off'); };

  async function api(path, opt = {}) {
    const r = await fetch(C.base + path, { ...opt, headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, Accept: 'application/json', ...(opt.headers || {}) }, cache: 'no-store' });
    const j = await r.json().catch(() => ({})); if (!r.ok) throw Object.assign(new Error((j.error && j.error.message) || 'erreur'), { status: r.status, body: j }); return j;
  }
  async function flush() {
    let q = queue(); if (!q.length) return;
    const rest = [];
    for (const item of q) { try { await api('/api/v1/jury/scores', { method: 'POST', body: JSON.stringify(item) }); } catch (e) { if (!e.status || e.status >= 500) rest.push(item); /* 4xx : note rejetée (verrouillée, conflit) → abandon */ } }
    saveQ(rest);
  }
  function render() {
    const p = state.performance, form = $('#jy-form'), head = $('#jy-perf');
    if (!p) { head.innerHTML = '<p class="meta">En attente du prochain passage…</p>'; form.hidden = true; return; }
    head.innerHTML = `<small>Sur scène</small><div class="who h2">${esc(p.candidate)} <small>${esc(p.country_name)}</small></div>`;
    if (state.conflict) { form.hidden = false; form.innerHTML = '<p class="adm-flash err">Conflit d’intérêt : candidat de votre pays. Vous ne notez pas ce passage.</p>'; return; }
    if (form.dataset.pid !== String(p.id)) {
      form.dataset.pid = p.id; current = Object.assign({}, state.my || {});
      form.innerHTML = state.criteria.map((c) => `<div class="crit"><div class="crit-h"><b>${esc(c.name)}</b><output id="o${c.id}">${current[c.id] ?? '—'}</output></div>
        <input type="range" min="0" max="${c.max}" step="0.1" value="${current[c.id] ?? c.max / 2}" data-cid="${c.id}" aria-label="${esc(c.name)}" ${state.locked ? 'disabled' : ''}>
        <div class="steps">${[0, 2, 4, 6, 8, 10].filter((v) => v <= c.max).map((v) => `<button type="button" data-set="${c.id}:${v}" ${state.locked ? 'disabled' : ''}>${v}</button>`).join('')}</div></div>`).join('')
        + '<button class="btn" id="jy-send" type="button">Valider mes notes</button>';
      form.querySelectorAll('input[type=range]').forEach((r) => r.addEventListener('input', () => { current[r.dataset.cid] = +r.value; $('#o' + r.dataset.cid).textContent = (+r.value).toFixed(1); dirty = true; schedule(); }));
      form.querySelectorAll('[data-set]').forEach((b) => b.addEventListener('click', () => { const [cid, v] = b.dataset.set.split(':'); const r = form.querySelector(`input[data-cid="${cid}"]`); r.value = v; r.dispatchEvent(new Event('input')); }));
      $('#jy-send').addEventListener('click', () => { send(true); });
    }
    form.hidden = false;
    form.querySelectorAll('input,button').forEach((el) => { el.disabled = !!state.locked || (el.id === 'jy-send' ? false : el.disabled); });
    if (state.locked) $('#jy-msg').textContent = 'Scores verrouillés : publiés par la régie.';
  }
  function schedule() { clearTimeout(timer); timer = setTimeout(() => send(false), 900); }
  async function send(manual) {
    if (!state || !state.performance || !Object.keys(current).length) return;
    const complete = state.criteria.every((c) => current[c.id] !== undefined);
    const payload = { performance_id: state.performance.id, scores: current, key: uuid() };
    dirty = false;
    try { await api('/api/v1/jury/scores', { method: 'POST', body: JSON.stringify(payload) }); conn(true); $('#jy-msg').textContent = manual ? (complete ? 'Notes enregistrées ✓' : 'Enregistré — notes incomplètes : renseignez tous les critères.') : 'Enregistré automatiquement ✓'; await flush(); }
    catch (e) {
      if (e.status && e.status < 500) { $('#jy-msg').textContent = e.message; }
      else { const q = queue().filter((x) => x.performance_id !== payload.performance_id); q.push(payload); saveQ(q); conn(false); $('#jy-msg').textContent = 'Hors ligne : notes conservées sur la tablette.'; }
    }
  }
  async function poll() {
    try {
      const s = await api('/api/v1/jury/state'); conn(true); offset = s.server_ms - Date.now();
      const changed = !state || (state.performance && s.performance && state.performance.id !== s.performance.id) || (!!state.performance !== !!s.performance);
      state = s; if (changed) { $('#jy-form').dataset.pid = ''; $('#jy-msg').textContent = ''; } render(); await flush();
    } catch (e) { if (e.status === 401) { location.href = C.base + '/admin/login'; return; } conn(false); }
    setTimeout(poll, state && state.performance ? 3000 : 5000);
  }
  setInterval(() => { if (state && state.performance && state.performance.started_at_ms) { const el = Date.now() + offset - state.performance.started_at_ms; $('#jy-clock').textContent = mmss(el) + ' / ' + mmss(state.performance.max_sec * 1000); } else $('#jy-clock').textContent = '0:00'; }, 500);
  addEventListener('online', () => { conn(true); flush(); });
  addEventListener('offline', () => conn(false));
  addEventListener('beforeunload', (e) => { if (dirty) { send(false); } });
  saveQ(queue()); poll();
})();
