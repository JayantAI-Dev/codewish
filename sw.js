/* CodeWish offline helper: keeps the page and motion games on this device so they work with the internet off. */
const CORE='cw-core-v4';
const CORE_FILES=['./','index.html','assets/anniversary.webp','assets/apology.webp','assets/balloon.webp','assets/cake.webp','assets/chai.webp','assets/confetti.webp','assets/envelope.webp','assets/farewell.webp','assets/gift-heart.webp','assets/gift.webp','assets/hero.webp','assets/marigold.webp','assets/mystery.webp','assets/note.webp','assets/phone.webp','assets/polaroid.webp','assets/ring.webp','assets/sculpt.webp','assets/sparkle.webp','assets/step-chat.webp','assets/step-check.webp','assets/step-link.webp','assets/step-price.webp','assets/wedding.webp'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(CORE).then(c=>c.addAll(CORE_FILES)).then(()=>self.skipWaiting()))});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(ks=>Promise.all(ks.filter(k=>k.startsWith('cw-core-')&&k!==CORE).map(k=>caches.delete(k)))).then(()=>self.clients.claim()))});
self.addEventListener('fetch',e=>{
  const r=e.request; if(r.method!=='GET')return;
  const url=new URL(r.url);
  if(url.origin===location.origin&&/^\/(api|revise|admin)(\/|$)/.test(url.pathname))return; // live server calls, never cached
  const home=url.origin===location.origin&&(url.pathname==='/'||url.pathname==='/index.html');
  if(r.mode==='navigate'&&!home){e.respondWith(fetch(r).catch(()=>caches.match(r)));return}
  if(r.mode==='navigate'){ // fresh page when online, saved copy when offline
    e.respondWith(fetch(r).then(res=>{const c=res.clone();caches.open(CORE).then(x=>x.put('index.html',c));return res}).catch(()=>caches.match('index.html')));return;
  }
  if((url.origin===location.origin&&/^\/(assets|vendor)\//.test(url.pathname))||/fonts\.(googleapis|gstatic)\.com$/.test(url.hostname)){
    e.respondWith(caches.match(r,{ignoreSearch:true}).then(hit=>hit||fetch(r).then(res=>{if(res.ok||res.type==='opaque'){const c=res.clone();caches.open(CORE).then(x=>x.put(r,c))}return res})));
  }
});
