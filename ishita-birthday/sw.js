/* Keeps this one page on the device so the smile and run games work with the internet off.
   If the page's assets change in a revision, raise the version number. */
const C='ishita-birthday-v4';
const FILES=['./','song.mp3','bagel.woff2','figtree.woff2','gaegu.woff2','g1.jpg','g2.jpg','g3.jpg','g4.jpg','run.jpg'];
self.addEventListener('install',e=>e.waitUntil(caches.open(C).then(c=>c.addAll(FILES)).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(n=>n.startsWith('ishita-birthday-')&&n!==C).map(n=>caches.delete(n)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{
  const r=e.request,u=new URL(r.url);
  if(r.method!=='GET'||u.origin!==location.origin)return;
  if(r.mode==='navigate'){ // newest page when online, saved copy when offline
    e.respondWith(fetch(r).then(res=>{if(res.ok){const c=res.clone();e.waitUntil(caches.open(C).then(x=>x.put('./',c)))}return res}).catch(()=>caches.match('./')));return;
  }
  // page files and the /vendor/ motion files (the page saves those itself)
  e.respondWith(caches.match(r,{ignoreSearch:true}).then(h=>h||fetch(r)));
});
