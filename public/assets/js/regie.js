// Régie du direct : lancer, arrêter, publier, rouvrir, flux, bandeau.
(() => {
  const root = document.getElementById('regie'); if (!root) return;
  const C = window.CASP, csrf = root.dataset.csrf, $ = (s) => document.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const mmss = (ms) => { const s = Math.max(0, Math.floor(ms / 1000)); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); };
  const msg = (t, err) => { const m = $('#rg-msg'); m.textContent = t; m.className = 'form-msg' + (err ? ' err' : ''); };
  let st = null, offset = 0;
  async function act(name, body = {}) {
    const r = await fetch(C.base + '/api/v1/control/' + name, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, Accept: 'application/json' }, body: JSON.stringify(body) });
    const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error((j.error && j.error.message) || 'Erreur'); return j;
  }
  async function refresh() {
    try {
      st = await (await fetch(C.base + '/api/v1/control/state', { cache: 'no-store', headers: { Accept: 'application/json' } })).json(); offset = st.server_ms - Date.now();
      const now = st.now;
      $('#rg-now').innerHTML = now ? `<p><b>${esc(now.candidate)}</b> — ${esc(now.country_name)} · ${esc(now.round)} <em>(${esc(now.state)})</em></p>` : '<p class="meta">Aucun passage en cours.</p>';
      $('#rg-max').textContent = now ? ' / ' + mmss(now.max_sec * 1000) : '';
      const s = st.scores;
      $('#rg-scores').innerHTML = s && s.count ? `<p>Jurés ayant noté : <b>${s.count}</b>/${st.jurors_total} · Moyenne provisoire : <b>${s.final !== null ? s.final.toFixed(2) : '—'}</b>${s.penalty ? ' (pénalité −' + s.penalty + ')' : ''}</p>`
        + (st.anomalies && st.anomalies.length ? '<p class="adm-flash err">Écart anormal détecté : ' + st.anomalies.map((a) => 'juré ' + a.juror_id + ' (' + a.score + ' vs ' + a.others_avg + ')').join(', ') + '</p>' : '') : (now ? '<p class="meta">En attente des notes du jury…</p>' : '');
    } catch (e) { msg('Connexion perdue…', true); }
  }
  setInterval(() => { const n = st && st.now; $('#rg-clock').textContent = n && n.started_at_ms && n.state === 'onstage' ? mmss(Date.now() + offset - n.started_at_ms) : '0:00'; }, 500);
  setInterval(refresh, 3000); refresh();
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('button'); if (!b) return;
    try {
      if (b.dataset.start) { await act('start', { performance_id: +b.dataset.start }); location.reload(); }
      else if (b.dataset.select) { await refresh(); }
      else if (b.dataset.reopen) { if (confirm('Rouvrir cette performance ? Le score publié sera retiré (action tracée).')) { await act('reopen', { performance_id: +b.dataset.reopen }); location.reload(); } }
      else if (b.dataset.stream) { await act('stream', { stream_id: +b.dataset.stream, active: +b.dataset.active }); location.reload(); }
      else if (b.id === 'rg-stop') { await act('stop'); msg('Fin du passage : le jury peut finaliser ses notes.'); refresh(); }
      else if (b.id === 'rg-publish') { const r = await act('publish'); msg('Score publié : ' + r.score.toFixed(2) + (r.anomalies && r.anomalies.length ? ' (écarts à vérifier)' : '')); setTimeout(() => location.reload(), 1200); }
      else if (b.id === 'rg-reset') { if (confirm('Réinitialiser l’état du direct ?')) { await act('reset'); location.reload(); } }
      else if (b.id === 'rg-ticker-clear') { await act('ticker_clear'); msg('Bandeau effacé.'); }
    } catch (err) { msg(err.message, true); }
  });
  $('#rg-ticker').addEventListener('submit', async (e) => { e.preventDefault(); const i = $('#rg-ticker-t'); try { await act('ticker', { text: i.value }); i.value = ''; msg('Message publié sur le site.'); } catch (err) { msg(err.message, true); } });
})();
