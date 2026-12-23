/* CASP — service worker : coquille en cache, hors-ligne, mises à jour, notifications push. */
const VERSION = 'casp-1.3.2';
const SHELL = VERSION + '-shell';
const RUNTIME = VERSION + '-runtime';
const SCOPE = self.registration.scope; // se termine par /
const u = (p) => new URL(p, SCOPE).toString();
const PRECACHE = ['offline', 'assets/css/app.css', 'assets/js/app.js', 'assets/js/sound.js', 'assets/js/cursor.js', 'assets/js/live.js', 'assets/js/bot.js', 'assets/js/fx.js', 'assets/js/intro.js',
  'assets/fonts/Anton.woff', 'assets/fonts/DMSans.woff', 'assets/img/logo-white-crop.png', 'assets/img/logo-black-crop.png', 'assets/img/logo-2019-white.png', 'assets/img/logo-2019-black.png', 'assets/img/hero-hand-white.png', 'assets/img/hero-hand-black.png', 'assets/img/icon-192.png'].map(u);

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(SHELL).then((c) => Promise.all(PRECACHE.map((url) => c.add(url).catch(() => null)))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

async function trim(cacheName, max) {
  const c = await caches.open(cacheName), keys = await c.keys();
  if (keys.length > max) { await Promise.all(keys.slice(0, keys.length - max).map((k) => c.delete(k))); }
}
async function networkFirst(req, timeoutMs) {
  const cache = await caches.open(RUNTIME);
  try {
    const net = await Promise.race([fetch(req), new Promise((_, rej) => setTimeout(() => rej(new Error('timeout')), timeoutMs))]);
    if (net && net.ok) { cache.put(req, net.clone()); trim(RUNTIME, 80); }
    return net;
  } catch (err) {
    const hit = await cache.match(req) || await caches.match(req);
    if (hit) return hit;
    throw err;
  }
}
async function staleWhileRevalidate(req) {
  const cache = await caches.open(RUNTIME);
  const hit = await cache.match(req);
  const net = fetch(req).then((r) => { if (r && r.ok) { cache.put(req, r.clone()); trim(RUNTIME, 80); } return r; }).catch(() => null);
  return hit || (await net) || Response.error();
}

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;
  const path = url.pathname.slice(new URL(SCOPE).pathname.length - 1); // chemin relatif au scope, commence par /
  if (path.startsWith('/admin') || path.startsWith('/install') || path.startsWith('/cron') || path.startsWith('/nl/')) return;
  if (path.startsWith('/assets/')) {
    e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((r) => { if (r.ok) { const c = r.clone(); caches.open(SHELL).then((ch) => ch.put(req, c)); } return r; })));
    return;
  }
  if (path.startsWith('/cache/') || path.startsWith('/api/')) { e.respondWith(networkFirst(req, 4000).catch(() => new Response('{"error":"offline"}', { status: 503, headers: { 'Content-Type': 'application/json' } }))); return; }
  if (req.mode === 'navigate') {
    e.respondWith(networkFirst(req, 5000).catch(() => caches.match(u('offline'))));
    return;
  }
  e.respondWith(staleWhileRevalidate(req));
});

self.addEventListener('push', (e) => {
  e.waitUntil((async () => {
    let d = { title: 'CASP', body: 'Du nouveau sur la plateforme', url: SCOPE };
    try { const r = await fetch(u('api/v1/push/latest'), { cache: 'no-store' }); if (r.ok) { d = Object.assign(d, await r.json()); } } catch (err) {}
    await self.registration.showNotification(d.title, { body: d.body, icon: u('assets/img/icon-192.png'), badge: u('assets/img/icon-192.png'), tag: 'casp-live', renotify: true, data: { url: d.url || SCOPE }, vibrate: [60, 40, 60] });
  })());
});
self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const target = new URL(e.notification.data && e.notification.data.url || SCOPE, SCOPE).toString();
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((cs) => { for (const c of cs) { if (c.url === target && 'focus' in c) return c.focus(); } return self.clients.openWindow(target); }));
});
self.addEventListener('message', (e) => { if (e.data === 'skipWaiting') self.skipWaiting(); });
