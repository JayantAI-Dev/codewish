/* Dearest Admin app: keeps the app shell for offline opening, shows push notifications. Order data is never cached. */
const C = 'dearest-admin-v3', SHELL = ['/admin/', '/admin/manifest.webmanifest', '/icon-192.png', '/apple-touch-icon.png', '/assets/logo-heart.webp'];
self.addEventListener('install', e => { e.waitUntil(caches.open(C).then(c => c.addAll(SHELL)).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k.startsWith('dearest-admin-') && k !== C).map(k => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin || u.pathname.startsWith('/api/')) return;   // API always live
  if (r.mode === 'navigate') {
    const home = u.pathname === '/admin/' || u.pathname === '/admin/index.html';   // only the dashboard itself is kept for offline
    e.respondWith(fetch(r).then(res => { if (home && res.ok) { const cp = res.clone(); caches.open(C).then(c => c.put('/admin/', cp)); } return res; }).catch(() => caches.match(home ? '/admin/' : r)));
    return;
  }
  if (SHELL.includes(u.pathname)) e.respondWith(caches.match(r).then(m => m || fetch(r)));
});
self.addEventListener('push', e => {
  let d = {}; try { d = e.data ? e.data.json() : {}; } catch (x) { d = { title: 'Dearest', body: e.data ? e.data.text() : '' }; }
  e.waitUntil(Promise.all([
    self.registration.showNotification(d.title || 'Dearest', {
      body: d.body || '', tag: d.tag || 'dearest', renotify: true, silent: false, requireInteraction: false,
      icon: '/icon-192.png', badge: '/favicon-32.png', vibrate: [120, 60, 120], timestamp: Date.now(),
      data: { url: d.url || '/admin/' }
    }),
    // if the admin app is open, let it play its chime and refresh
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(ws => ws.forEach(w => w.postMessage({ ping: { title: d.title, body: d.body, url: d.url } })))
  ]));
});
self.addEventListener('notificationclick', e => {
  e.notification.close();
  const url = new URL(e.notification.data && e.notification.data.url || '/admin/', location.origin).href;
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(ws => {
    for (const w of ws) if (w.url.includes('/admin/')) { w.postMessage({ open: url }); return w.focus(); }
    return self.clients.openWindow(url);
  }));
});
