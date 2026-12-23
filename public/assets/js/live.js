// Direct : polling adaptatif des snapshots JSON (ETag/304), pastille, bandeau, page Direct, classements, tableau.
import { sound } from './sound.js';
const C = window.CASP, I = C.i || {};
const $ = (s, r = document) => r.querySelector(s);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const flag = (iso) => /^[a-z]{2}$/i.test(iso || '') ? String.fromCodePoint(...[...iso.toUpperCase()].map((c) => 0x1F1E6 + c.charCodeAt(0) - 65)) : '';
const fmt = (n) => Number(n).toFixed(2).replace('.', ',');
export const live = { data: null, offsetMs: 0, listeners: [] };

async function getJson(path) {
  const r = await fetch(C.base + path, { cache: 'no-cache', headers: { Accept: 'application/json' } });
  if (!r.ok) throw new Error('HTTP ' + r.status);
  return r.json();
}

let timer = null, lastVersion = -1, failures = 0;
function interval() {
  const d = live.data;
  if (document.hidden) return 60000;
  if (document.documentElement.getAttribute('data-saver') === '1') return d && d.status !== 'idle' ? 8000 : 30000;
  if (!d || !d.edition) return 60000;
  if (d.status === 'onstage' || d.status === 'scoring') return 4000;
  return d.edition.status === 'live' ? 15000 : 60000;
}
async function tick() {
  try {
    let d;
    try { d = await getJson('/cache/live.json'); } catch (e) { d = await getJson('/api/v1/live'); }
    failures = 0;
    live.offsetMs = d.server_ms ? d.server_ms - Date.now() : 0;
    const changed = d.version !== lastVersion;
    live.data = d; lastVersion = d.version;
    document.documentElement.classList.remove('offline');
    const st = $('#stamp'); if (st) st.textContent = (I.updated || '') + ' ' + new Date().toLocaleTimeString();
    live.listeners.forEach((fn) => fn(d, changed));
  } catch (e) {
    failures++;
    const st = $('#stamp'); if (st) st.textContent = I.offline || 'offline';
  }
  clearTimeout(timer);
  timer = setTimeout(tick, interval() * Math.min(4, 1 + failures));
}
export function startLive() {
  document.addEventListener('visibilitychange', () => { if (!document.hidden) { clearTimeout(timer); tick(); } });
  addEventListener('online', () => { clearTimeout(timer); tick(); });
  tick();
}

/* ---------- pastille « EN DIRECT », bandeau, carte d'accueil ---------- */
function globalUi(d) {
  const isLive = d.edition && (d.edition.status === 'live' || d.status !== 'idle' || d.stream);
  const pill = $('#livepill'); if (pill) pill.hidden = !(isLive && (d.stream || d.status !== 'idle'));
  const tk = $('#ticker');
  if (tk) {
    if (d.ticker && d.ticker.length) { tk.hidden = false; tk.innerHTML = '<div>' + d.ticker.map(esc).join('   ●   ') + '</div>'; } else tk.hidden = true;
  }
  const hl = $('#home-live');
  if (hl) {
    if (d.now) { hl.hidden = false; hl.innerHTML = `<small>${esc(I.now)}</small><strong class="who">${flag(d.now.country)} ${esc(d.now.candidate)}</strong> <a class="btn sm" href="${C.base}${C.lang === 'fr' ? '' : '/' + C.lang}/direct">${esc(I.live)}</a>`; }
    else if (d.last_result) { hl.hidden = false; hl.innerHTML = `<small>${esc(I.last)}</small><br><strong>${flag(d.last_result.country)} ${esc(d.last_result.candidate)} — ${fmt(d.last_result.score)}</strong>`; }
    else hl.hidden = true;
  }
}
live.listeners.push(globalUi);

/* ---------- page Direct ---------- */
function mmss(ms) { const s = Math.max(0, Math.floor(ms / 1000)); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); }
let playerKey = '', revealDone = 0, clockT = null;

function mountPlayer(s) {
  const box = $('#player-box'), empty = $('#player-empty'), pl = $('#player');
  if (!box) return;
  const key = s ? s.provider + '|' + s.ref + (pl.dataset.audioMode || '') : '';
  if (key === playerKey) return;
  playerKey = key;
  box.innerHTML = '';
  if (!s) { empty.hidden = false; return; }
  empty.hidden = true;
  const audioMode = pl.dataset.audioMode === '1' || document.documentElement.getAttribute('data-saver') === '1' && pl.dataset.audioMode !== '0' && s.audio_ref;
  const ab = $('#btn-audio'); if (ab) ab.hidden = !s.audio_ref;
  if (audioMode && s.audio_ref) {
    box.innerHTML = '<audio controls autoplay style="position:absolute;inset:auto 0 0 0;width:100%"></audio>';
    attachHls($('audio', box), s.audio_ref);
    return;
  }
  if (s.provider === 'youtube') {
    const m = String(s.ref).match(/(?:v=|youtu\.be\/|embed\/|live\/)?([A-Za-z0-9_-]{6,15})$/);
    const id = m ? m[1] : s.ref;
    box.innerHTML = `<iframe src="https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}?autoplay=1&rel=0&modestbranding=1" title="${esc(s.title)}" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>`;
  } else if (s.provider === 'facebook') {
    box.innerHTML = `<iframe src="https://www.facebook.com/plugins/video.php?href=${encodeURIComponent(s.ref)}&show_text=false&autoplay=true" title="${esc(s.title)}" allow="autoplay; encrypted-media; fullscreen" allowfullscreen></iframe>`;
  } else { // hls
    box.innerHTML = '<video controls autoplay playsinline></video>';
    attachHls($('video', box), s.ref);
  }
}
function attachHls(el, url) {
  if (el.canPlayType('application/vnd.apple.mpegurl')) { el.src = url; return; }
  const s = document.createElement('script');
  s.src = 'https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js';
  s.onload = () => { if (window.Hls && window.Hls.isSupported()) { const h = new window.Hls({ capLevelToPlayerSize: true }); h.loadSource(url); h.attachMedia(el); } else el.src = url; };
  document.head.appendChild(s);
}

function renderNow(d) {
  const nc = $('#nowcard'); if (!nc) return;
  const nowMs = Date.now() + live.offsetMs;
  if (d.now) {
    nc.innerHTML = `<small>${esc(I.now)} · ${esc(d.now.round || '')}${d.now.group ? ' · ' + esc(d.now.group) : ''}</small><div class="who">${flag(d.now.country)} ${esc(d.now.candidate)}</div><div class="clock" id="clock">0:00</div>
      <small>${esc(d.now.country_name)}</small>`;
    clearInterval(clockT);
    const clock = $('#clock');
    const upd = () => {
      if (!d.now.started_at_ms) return;
      const el = Date.now() + live.offsetMs - d.now.started_at_ms;
      clock.textContent = mmss(el) + ' / ' + mmss(d.now.max_sec * 1000);
      clock.classList.toggle('over', el > d.now.max_sec * 1000);
    };
    if (d.now.state === 'onstage') { upd(); clockT = setInterval(upd, 500); } else { clock.textContent = '—'; }
  } else if (d.last_result) {
    clearInterval(clockT);
    const lr = d.last_result;
    const pending = d.reveal_at && nowMs < d.reveal_at;
    nc.innerHTML = `<small>${esc(I.last)} · ${esc(lr.round || '')}</small><div class="who">${flag(lr.country)} ${esc(lr.candidate)}</div><div class="score" id="score">${pending ? '…' : fmt(lr.score)}</div><small>${I.rank} ${lr.rank || ''}</small>`;
    if (pending && revealDone !== lr.performance_id) {
      revealDone = lr.performance_id;
      sound.drumroll(Math.max(1, (d.reveal_at - nowMs) / 1000));
      setTimeout(() => { const sc = $('#score'); if (sc) sc.textContent = fmt(lr.score); sound.crowd(16); document.dispatchEvent(new CustomEvent('casp:reveal')); }, Math.max(0, d.reveal_at - nowMs));
    }
  } else { clearInterval(clockT); nc.innerHTML = `<p class="muted">${esc(I.idle)}</p>`; }
}

function renderNext(d) {
  const ol = $('#live-next'); if (!ol) return;
  ol.innerHTML = (d.next || []).map((n) => `<li>${flag(n.country)} ${esc(n.candidate)} <small>${esc(n.country_name)}</small></li>`).join('') || `<li class="muted">—</li>`;
}

let stdVersion = -1;
async function renderMiniStd(d) {
  const box = $('#live-std'); if (!box || !d.round) return;
  if (stdVersion === d.version) return; stdVersion = d.version;
  try {
    const s = await getJson('/cache/standings.json');
    const r = (s.rounds || []).find((x) => x.id === d.round.id);
    const rows = r ? Object.values(r.groups).flat().sort((a, b) => b.score - a.score).slice(0, 8) : [];
    box.innerHTML = rows.length ? rows.map((x, i) => `<div class="row"><b>${i + 1}</b><span>${flag(x.country)} ${esc(x.candidate)}</span><b>${fmt(x.score)}</b></div>`).join('') : `<p class="muted">—</p>`;
  } catch (e) { /* hors ligne */ }
}

function liveCountdown(d) {
  const el = $('#countdown'); if (!el) return;
  const at = el.dataset.at || (d.next_stream && d.next_stream.starts_at);
  if (!at || d.stream) { el.textContent = ''; return; }
  const t = Date.parse(at.replace(' ', 'T') + 'Z');
  const upd = () => { const ms = t - (Date.now() + live.offsetMs); el.textContent = ms > 0 ? `T-${Math.floor(ms / 3600000)}h ${String(Math.floor(ms / 60000) % 60).padStart(2, '0')}m ${String(Math.floor(ms / 1000) % 60).padStart(2, '0')}s` : ''; };
  upd(); clearInterval(el._t); el._t = setInterval(upd, 1000);
}

async function pollChat(state) {
  try {
    const r = await getJson('/api/v1/chat?after=' + state.last);
    const log = $('#chat-log');
    r.messages.forEach((m) => { state.last = Math.max(state.last, m.id); const li = document.createElement('li'); li.innerHTML = `<b>${esc(m.nick)}</b> ${esc(m.body)}`; log.appendChild(li); });
    if (r.messages.length) log.scrollTop = log.scrollHeight;
    while (log.children.length > 120) log.removeChild(log.firstChild);
    Object.entries(r.reactions || {}).forEach(([k, v]) => { const b = $(`#react [data-r="${k}"] b`); if (b) b.textContent = v; });
  } catch (e) {}
}

async function post(path, body) {
  const r = await fetch(C.base + path, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': C.csrf, Accept: 'application/json' }, body: JSON.stringify(body) });
  const j = await r.json().catch(() => ({}));
  if (!r.ok) throw Object.assign(new Error((j.error && j.error.message) || j.message || 'error'), { status: r.status });
  return j;
}

function initLivePage() {
  const page = $('#live-page'); if (!page) return;
  live.listeners.push((d, changed) => {
    mountPlayer(d.stream); renderNow(d); renderNext(d); renderMiniStd(d); liveCountdown(d);
    const le = $('#live-edition'); if (le && d.edition) le.textContent = 'CASP ' + d.edition.year + ' · ' + d.edition.city;
  });
  const pl = $('#player');
  $('#btn-audio')?.addEventListener('click', () => { pl.dataset.audioMode = pl.dataset.audioMode === '1' ? '0' : '1'; playerKey = ''; mountPlayer(live.data && live.data.stream); });
  $('#btn-cinema')?.addEventListener('click', () => document.body.classList.toggle('cinema'));
  $('#btn-wall')?.addEventListener('click', () => { document.body.classList.toggle('wall'); if (document.body.classList.contains('wall') && document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(() => {}); });
  // réactions
  document.querySelectorAll('#react button').forEach((b) => b.addEventListener('click', async () => {
    sound.snap(); const n = b.querySelector('b'); n.textContent = (+n.textContent || 0) + 1;
    try { await post('/api/v1/reactions', { kind: b.dataset.r }); } catch (e) {}
  }));
  // chat
  const state = { last: 0 };
  const nick = $('#chat-nick'); try { nick.value = localStorage.getItem('casp_nick') || ''; } catch (e) {}
  $('#chat-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const msg = $('#chat-msg'); if (!msg.value.trim()) return;
    try { localStorage.setItem('casp_nick', nick.value); } catch (er) {}
    try { const r = await post('/api/v1/chat', { nick: nick.value, body: msg.value }); msg.value = ''; if (r.pending) toast(I.sent); pollChat(state); }
    catch (er) { toast(er.message || I.err); }
  });
  pollChat(state); setInterval(() => { if (!document.hidden) pollChat(state); }, 6000);
  // vote du public
  document.querySelectorAll('#vote [data-cand]').forEach((b) => b.addEventListener('click', async () => {
    const m = $('#vote-msg');
    try { const r = await post('/api/v1/vote', { candidate_id: +b.dataset.cand }); m.textContent = r.message; sound.crowd(8); } catch (er) { m.textContent = er.message; }
  }));
}
export function toast(msg) {
  const t = $('#toast'); if (!t) return; t.textContent = msg; t.hidden = false;
  clearTimeout(t._h); t._h = setTimeout(() => { t.hidden = true; }, 3500);
}

/* ---------- page Classements ---------- */
function initStandings() {
  const page = $('#std-page'); if (!page) return;
  const tabs = page.querySelectorAll('#std-tabs [data-tab]');
  let cur = 'general';
  const mine = (() => { try { return localStorage.getItem('casp_country') || ''; } catch (e) { return ''; } })();
  const show = (t) => {
    cur = t;
    tabs.forEach((b) => b.toggleAttribute('aria-current', b.dataset.tab === t));
    page.querySelectorAll('[data-pane]').forEach((p) => { p.hidden = t === 'mine' ? p.dataset.pane !== 'general' : p.dataset.pane !== t; });
    page.querySelectorAll('tr[data-country]').forEach((tr) => { tr.hidden = t === 'mine' ? tr.dataset.country !== mine : false; tr.classList.toggle('mine', !!mine && tr.dataset.country === mine && t !== 'mine'); });
  };
  tabs.forEach((b) => b.addEventListener('click', () => show(b.dataset.tab)));
  if (mine) { $('#tab-mine').hidden = false; }
  show('general');
  let v = -1;
  live.listeners.push(async (d) => {
    if (d.version === v) return; if (v !== -1) { /* nouvelle version → recharge les tableaux */ try { const html = await (await fetch(location.href, { cache: 'no-cache' })).text(); const doc = new DOMParser().parseFromString(html, 'text/html'); const nb = doc.querySelector('#std-body'); if (nb) { $('#std-body').innerHTML = nb.innerHTML; show(cur); } } catch (e) {} } v = d.version;
  });
}
function initBracket() {
  if (!$('#bracket-page')) return;
  let v = -1;
  live.listeners.push(async (d) => { if (d.version === v) return; if (v !== -1) { try { const html = await (await fetch(location.href, { cache: 'no-cache' })).text(); const doc = new DOMParser().parseFromString(html, 'text/html'); $('#bracket').innerHTML = doc.querySelector('#bracket').innerHTML; } catch (e) {} } v = d.version; });
}

export function initLive() { initLivePage(); initStandings(); initBracket(); startLive(); }
