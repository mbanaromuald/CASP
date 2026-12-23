// Administration : atelier IA, tests, traductions, confirmations.
(() => {
  const C = window.CASP;
  const post = async (url, body) => {
    const r = await fetch(C.base + url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf, Accept: 'application/json' }, body: JSON.stringify(body) });
    const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error((j.error && j.error.message) || j.message || 'Erreur'); return j;
  };
  document.querySelectorAll('[data-test]').forEach((b) => b.addEventListener('click', async () => {
    const m = document.getElementById('test-msg'); m.textContent = 'Test en cours…'; m.className = 'form-msg';
    try { const j = await post('/admin/test/' + b.dataset.test, {}); m.textContent = j.message; m.className = 'form-msg' + (j.ok ? '' : ' err'); } catch (e) { m.textContent = e.message; m.className = 'form-msg err'; }
  }));
  document.querySelectorAll('[data-savetest]').forEach((b) => b.addEventListener('click', async () => {
    const f = b.closest('form'), m = f.querySelector('.form-msg'); m.className = 'form-msg'; m.textContent = 'Enregistrement…'; b.disabled = true;
    try {
      const r = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json', 'X-Requested-With': 'fetch', 'X-CSRF-Token': C.csrf } });
      if (!r.ok) throw new Error('Enregistrement impossible');
      m.textContent = 'Enregistré — test en cours…';
      const j = await post('/admin/test/' + b.dataset.savetest, {});
      m.textContent = j.message; m.className = 'form-msg' + (j.ok ? '' : ' err');
    } catch (e) { m.textContent = e.message; m.className = 'form-msg err'; }
    b.disabled = false;
  }));
  document.querySelectorAll('[data-ai-translate]').forEach((b) => b.addEventListener('click', async () => {
    const m = document.getElementById('ai-msg'); m.textContent = 'Traduction en cours (quelques secondes)…';
    try { const j = await post('/admin/ai/run', { feature: 'translate', news_id: +b.dataset.aiTranslate, target: b.dataset.target }); m.innerHTML = j.saved + ' — <a href="' + j.url + '">Ouvrir le brouillon</a>'; } catch (e) { m.textContent = e.message; m.className = 'form-msg err'; }
  }));
  document.querySelectorAll('#ai-tools [data-tool]').forEach((card) => {
    const run = card.querySelector('[data-run]'); if (!run) return;
    run.addEventListener('click', async () => {
      const out = card.querySelector('[data-out]'); out.textContent = 'Génération en cours…'; run.disabled = true;
      const q = (s) => card.querySelector(s);
      const body = { feature: card.dataset.tool, text: q('[data-in]') ? q('[data-in]').value : '', target: q('[data-target]') ? q('[data-target]').value : 'fr', segment: q('[data-segment]') ? q('[data-segment]').value : '',
        project: q('[data-project]') ? q('[data-project]').value : '', donor: q('[data-donor]') ? q('[data-donor]').value : '', edition_id: q('[data-edition]') ? +q('[data-edition]').value : 0, performance_id: q('[data-perf]') ? +q('[data-perf]').value : 0,
        news_id: q('[data-news]') ? +q('[data-news]').value : 0, save: run.dataset.save || '' };
      try {
        const j = await post('/admin/ai/run', body);
        out.textContent = j.text;
        if (j.saved) { const a = document.createElement('div'); a.className = 'adm-flash ok'; a.innerHTML = j.saved + (j.url ? ' — <a href="' + j.url + '">Ouvrir</a>' : ''); out.after(a); }
      } catch (e) { out.textContent = '⚠ ' + e.message; }
      run.disabled = false;
    });
  });
})();
