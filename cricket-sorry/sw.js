/* Keeps this one page on the device so the candles work with the internet off.
   If the page's assets change in a revision, raise the version number. */
const C='cricket-sorry-v1';
const FILES=['./','song.mp3','young.woff2','hanken.woff2','kalam.woff2'];
self.addEventListener('install',e=>e.waitUntil(caches.open(C).then(c=>c.addAll(FILES)).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(n=>n.startsWith('cricket-sorry-')&&n!==C).map(n=>caches.delete(n)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{
  const r=e.request,u=new URL(r.url);
  if(r.method!=='GET'||u.origin!==location.origin||!u.href.startsWith(self.registration.scope))return;
  if(r.mode==='navigate'){ // newest page when online, saved copy when offline
    e.respondWith(fetch(r).then(res=>{if(res.ok){const c=res.clone();e.waitUntil(caches.open(C).then(x=>x.put('./',c)))}return res}).catch(()=>caches.match('./')));return;
  }
  e.respondWith(caches.match(r,{ignoreSearch:true}).then(h=>h||fetch(r)));
});
