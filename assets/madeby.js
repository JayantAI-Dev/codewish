/* "Made with Dearest" credit on every delivered page: a small, quiet link so people who love the page can make one too.
   - If the page already has its own "Made with … Dearest" link, that link is kept and only tagged for counting.
   - Otherwise a small credit is added after the page's own content.
   - On full-screen pages that don't scroll, or where the credit would be hidden behind the page's art,
     it shows instead as a small pill near the bottom after 45 seconds, which can be closed.
   The link is tagged (?ref=madeby) so the site can count visits from it. */
(function () {
  'use strict';
  if (window.__dmb) return; window.__dmb = true;
  const slug = (location.pathname.split('/').filter(Boolean)[0] || '').toLowerCase().replace(/[^a-z0-9-]/g, '').slice(0, 40);
  const href = 'https://fromdearest.tech/?ref=madeby&utm_content=' + encodeURIComponent(slug);
  const css = `.dmb{all:initial;display:flex;justify-content:center;padding:28px 16px calc(28px + env(safe-area-inset-bottom))}
  .dmb a{all:initial;display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:999px;background:rgba(255,255,255,.9);color:#5b1230;font:600 13.5px/1.3 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;box-shadow:0 4px 18px rgba(60,10,30,.16);cursor:pointer;white-space:nowrap;-webkit-tap-highlight-color:transparent}
  .dmb a span{font-weight:400;color:#8a4a5e}.dmb svg{width:16px;height:16px;flex:none}
  .dmb.pill{position:fixed;left:0;right:0;bottom:calc(14px + env(safe-area-inset-bottom));padding:0;z-index:2147483000;opacity:0;transform:translateY(20px);transition:opacity .6s,transform .6s;pointer-events:none;align-items:center;gap:6px}
  .dmb.pill.on{opacity:1;transform:none}.dmb.pill.on a,.dmb.pill.on .x{pointer-events:auto}.dmb.pill a span{display:none}
  .dmb .x{all:initial;width:26px;height:26px;border-radius:50%;background:rgba(255,255,255,.9);color:#5b1230;font:17px/26px sans-serif;text-align:center;cursor:pointer;box-shadow:0 4px 14px rgba(60,10,30,.14)}
  @media (max-width:460px){.dmb a span{display:none}}
  @media (prefers-reduced-motion:reduce){.dmb.pill{transition:none}}`;
  const heart = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#e85a7f" d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 2.8 4.5 6.6 4.5c2.2 0 3.6 1.3 4.4 2.6.8-1.3 2.2-2.6 4.4-2.6 3.8 0 5.7 3.9 4.2 7.3C19.5 16.4 12 21 12 21z"/></svg>';

  function mount() {
    // the page already credits Dearest: just tag that link
    const own = [...document.querySelectorAll('a[href]')].find((a) => { try { const u = new URL(a.href); return u.hostname === 'fromdearest.tech' && (u.pathname === '/' || u.pathname === '') && /dearest/i.test(a.textContent); } catch (e) { return false; } });
    if (own) { own.href = href; own.target = '_blank'; own.rel = 'noopener'; return; }

    const st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
    const box = document.createElement('div'); box.className = 'dmb';
    box.innerHTML = `<a href="${href}" target="_blank" rel="noopener">${heart}Made with love on Dearest <span>· make one for someone you love</span></a>`;
    document.body.appendChild(box);
    let pill = false;
    const toPill = () => {
      if (pill) return; pill = true; box.classList.add('pill');
      box.insertAdjacentHTML('beforeend', '<button class="x" type="button" aria-label="Close">×</button>');
      box.querySelector('.x').addEventListener('click', () => box.remove());
      setTimeout(() => box.classList.add('on'), 45000);
    };
    const root = document.scrollingElement || document.documentElement;
    const scrolls = () => root.scrollHeight > innerHeight * 1.15 && !/hidden|clip/.test(getComputedStyle(document.body).overflowY + getComputedStyle(document.documentElement).overflowY);
    // hidden behind the page's own art when it comes into view? then use the pill instead
    if ('IntersectionObserver' in window) new IntersectionObserver((es, ob) => {
      if (!es[0].isIntersecting || pill) return; const r = box.getBoundingClientRect();
      const el = document.elementFromPoint(innerWidth / 2, Math.min(innerHeight - 4, Math.max(4, r.top + r.height / 2)));
      if (el && !box.contains(el)) toPill(); ob.disconnect();
    }).observe(box);
    // pages that never scroll (or stay locked a long time): show the pill
    setTimeout(() => { if (!pill && !scrolls()) toPill(); }, 1500);
  }
  if (document.readyState === 'complete') setTimeout(mount, 300); else addEventListener('load', () => setTimeout(mount, 300));
})();
