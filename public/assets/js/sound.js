// Sons synthétisés (Web Audio) : grattement de plume, claquement de doigts, tic de stylo, foule. Aucun fichier audio.
let ctx = null, master = null, noiseBuf = null, scratchGain = null, scratchFilter = null, idleT = 0;
let on = false;
try { on = localStorage.getItem('casp_sound') === '1'; } catch (e) {}

function ensure() {
  if (ctx) { if (ctx.state === 'suspended') ctx.resume(); return true; }
  const AC = window.AudioContext || window.webkitAudioContext;
  if (!AC) return false;
  ctx = new AC();
  master = ctx.createGain(); master.gain.value = 0.55; master.connect(ctx.destination);
  const len = ctx.sampleRate;
  noiseBuf = ctx.createBuffer(1, len, ctx.sampleRate);
  const d = noiseBuf.getChannelData(0);
  for (let i = 0; i < len; i++) d[i] = Math.random() * 2 - 1;
  // boucle de grattement continu, muette par défaut
  const src = ctx.createBufferSource(); src.buffer = noiseBuf; src.loop = true;
  scratchFilter = ctx.createBiquadFilter(); scratchFilter.type = 'bandpass'; scratchFilter.frequency.value = 2200; scratchFilter.Q.value = 0.9;
  scratchGain = ctx.createGain(); scratchGain.gain.value = 0;
  src.connect(scratchFilter); scratchFilter.connect(scratchGain); scratchGain.connect(master); src.start();
  return true;
}

function burst(freq, q, dur, gain, delay = 0) {
  const t = ctx.currentTime + delay;
  const s = ctx.createBufferSource(); s.buffer = noiseBuf;
  const f = ctx.createBiquadFilter(); f.type = 'bandpass'; f.frequency.value = freq; f.Q.value = q;
  const g = ctx.createGain(); g.gain.setValueAtTime(gain, t); g.gain.exponentialRampToValueAtTime(0.001, t + dur);
  s.connect(f); f.connect(g); g.connect(master); s.start(t, Math.random() * 0.5, dur + 0.02);
}

export const sound = {
  get enabled() { return on; },
  set(v) {
    on = !!v;
    try { localStorage.setItem('casp_sound', on ? '1' : '0'); } catch (e) {}
    if (on) { ensure(); sound.snap(); } else if (scratchGain) { scratchGain.gain.value = 0; }
    document.dispatchEvent(new CustomEvent('casp:sound', { detail: on }));
  },
  toggle() { sound.set(!on); return on; },
  unlock() { if (on) ensure(); },
  // v = vitesse du pointeur (px/frame) : volume et timbre suivent le geste
  scratch(v) {
    if (!on || !ensure()) return;
    const g = Math.min(0.12, v * 0.0035);
    scratchGain.gain.setTargetAtTime(g, ctx.currentTime, 0.02);
    scratchFilter.frequency.setTargetAtTime(1400 + Math.min(2600, v * 40), ctx.currentTime, 0.03);
    clearTimeout(idleT);
    idleT = setTimeout(() => { if (scratchGain) scratchGain.gain.setTargetAtTime(0, ctx.currentTime, 0.04); }, 90);
  },
  snap(delay = 0, vol = 0.9) {
    if (!on || !ensure()) return;
    burst(2600 + Math.random() * 500, 1.3, 0.07, 0.55 * vol, delay);
    const t = ctx.currentTime + delay;
    const o = ctx.createOscillator(); o.type = 'sine'; o.frequency.setValueAtTime(220, t); o.frequency.exponentialRampToValueAtTime(90, t + 0.05);
    const g = ctx.createGain(); g.gain.setValueAtTime(0.25 * vol, t); g.gain.exponentialRampToValueAtTime(0.001, t + 0.06);
    o.connect(g); g.connect(master); o.start(t); o.stop(t + 0.08);
  },
  tick() {
    if (!on || !ensure()) return;
    const t = ctx.currentTime;
    const o = ctx.createOscillator(); o.type = 'square'; o.frequency.value = 1800;
    const g = ctx.createGain(); g.gain.setValueAtTime(0.04, t); g.gain.exponentialRampToValueAtTime(0.0005, t + 0.03);
    o.connect(g); g.connect(master); o.start(t); o.stop(t + 0.04);
  },
  swoosh() {
    if (!on || !ensure()) return;
    const t = ctx.currentTime;
    const s = ctx.createBufferSource(); s.buffer = noiseBuf;
    const f = ctx.createBiquadFilter(); f.type = 'bandpass'; f.Q.value = 0.8; f.frequency.setValueAtTime(400, t); f.frequency.exponentialRampToValueAtTime(4000, t + 0.28);
    const g = ctx.createGain(); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.18, t + 0.12); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.32);
    s.connect(f); f.connect(g); g.connect(master); s.start(t, 0, 0.4);
  },
  // salve de claquements de doigts : la salle qui applaudit à la slam
  crowd(n = 14) {
    if (!on || !ensure()) return;
    for (let i = 0; i < n; i++) sound.snap(i * 0.06 + Math.random() * 0.2, 0.35 + Math.random() * 0.4);
  },
  drumroll(sec = 2) {
    if (!on || !ensure()) return;
    const t0 = ctx.currentTime;
    for (let i = 0; i < sec * 18; i++) burst(900 + Math.random() * 300, 2, 0.04, 0.08 + (i / (sec * 18)) * 0.18, i / 18);
  },
};
