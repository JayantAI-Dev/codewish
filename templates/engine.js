/* Dearest template engine. A template page sets window.TPL (theme + demo content) and loads art.js and this file.
   Everything is built here, so the same engine renders every template and, for a real order, the builder can
   copy the template page and swap the demo content for the customer's. Demo names only (Golu, Riya…). */
(function () {
  const T = window.TPL, A = window.DA, D = T.demo || {}, W = T.wedding || null, th = T.theme;
  const $ = (s, r = document) => r.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const embed = /[?&]embed=1/.test(location.search);
  const C = { a: th.a, b: th.b, s: th.s, i: th.ink, p: th.paper, g: th.g || th.a, bg: th.bg, leaf: th.leaf };

  /* ---------- theme ---------- */
  const fams = [th.head, th.body, th.hand].filter(Boolean).map((f) => 'family=' + f.replace(/ /g, '+') + (f === th.body ? ':wght@400;600;700;800' : f === th.hand ? ':wght@500;700' : '')).join('&');
  const lk = document.createElement('link'); lk.rel = 'stylesheet'; lk.href = 'https://fonts.googleapis.com/css2?' + fams + '&display=swap'; document.head.appendChild(lk);
  const rs = document.documentElement.style;
  Object.entries({ bg: th.bg, paper: th.paper, ink: th.ink, muted: th.muted, a: th.a, b: th.b, s: th.s, g: th.g || th.a, on: th.on || '#fff', hf: `"${th.head}"`, bf: `"${th.body}"`, hand: `"${th.hand || 'Caveat'}"` }).forEach(([k, v]) => rs.setProperty('--' + k, v));
  document.body.classList.add('lay-' + (th.layout || 'classic'));
  if (embed) document.body.classList.add('embed');
  if (th.layout === 'garden') rs.setProperty('--flor', `url("data:image/svg+xml,${encodeURIComponent(A.bouquet(C))}")`);
  const mt = document.createElement('meta'); mt.name = 'theme-color'; mt.content = th.bg; document.head.appendChild(mt);

  /* ---------- tiny sound: a soft sparkle on reveals only ---------- */
  let ctx = null;
  const sparkle = () => { try { ctx = ctx || new (window.AudioContext || window.webkitAudioContext)(); if (ctx.state === 'suspended') ctx.resume(); const t0 = ctx.currentTime;
    [1568, 2093, 2637, 3136].forEach((f, i) => { const o = ctx.createOscillator(), g = ctx.createGain(), t = t0 + i * .06; o.type = 'sine'; o.frequency.value = f; g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(.09 - i * .015, t + .01); g.gain.exponentialRampToValueAtTime(.0001, t + .7); o.connect(g); g.connect(ctx.destination); o.start(t); o.stop(t + .8); }); } catch (e) {} };

  /* ---------- decoration ---------- */
  const deco = document.createElement('div'); deco.className = 'deco';
  const dk = th.deco || ['sparkle'];
  if (!RM) for (let i = 0; i < 12; i++) { const k = dk[i % dk.length]; const el = document.createElement('i'); el.innerHTML = k === 'petal' ? `<svg viewBox="0 0 30 20"><path d="M2 10 C8 0 22 0 28 10 C22 20 8 20 2 10Z" fill="${C.g}"/></svg>` : k === 'heart' ? A.heart(C) : k === 'marigold' ? `<svg viewBox="0 0 40 40">${A.marigold(C, 18, 20, 20)}</svg>` : (A[k] ? A[k](C, i % 2 ? C.b : C.g) : A.sparkle(C));
    el.style.cssText = `left:${(i * 37 + 5) % 96}%;--w:${18 + (i * 7) % 26}px;--d:${16 + (i * 5) % 14}s;--dl:-${(i * 3.1) % 18}s;--x:${(i % 2 ? 1 : -1) * (20 + i * 4)}px;--o:${th.decoOpacity || .45}`; deco.appendChild(el); }
  document.body.appendChild(deco);

  const main = document.createElement('main'); document.body.appendChild(main);
  const add = (html) => { main.insertAdjacentHTML('beforeend', html); return main.lastElementChild; };
  const head = (k, h, p) => `<div class="head reveal">${k ? `<div class="k hand">${esc(k)}</div>` : ''}<h2>${esc(h)}</h2>${p ? `<p>${esc(p)}</p>` : ''}</div>`;
  const toast = (m) => { let t = $('.toast'); if (!t) { t = document.createElement('div'); t.className = 'toast'; document.body.appendChild(t); } t.textContent = m; t.classList.add('on'); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove('on'), 3200); };

  /* ---------- opener ---------- */
  if (!embed) {
    const op = document.createElement('div'); op.className = 'opener';
    const isW = !!W;
    op.innerHTML = `<div class="ob">${isW ? `<div class="doors"><b></b><b></b></div>` : `<div class="env"><div class="bk"></div><div class="sl"></div><div class="fl"></div><div class="seal">${A.heart({ ...C, a: C.g === C.a ? '#fff' : C.g })}</div></div>`}
      <h2>${esc(isW ? (D.openTitle || "You're invited") : (D.openTitle || `For ${D.to} 💌`))}</h2>
      <button class="tap" type="button">${esc(D.openBtn || (isW ? 'Open the invitation' : 'Tap to open'))}</button></div>`;
    document.body.appendChild(op); document.body.style.overflow = 'hidden';
    op.querySelector('.tap').onclick = () => { sparkle(); op.classList.add('open'); setTimeout(() => { op.classList.add('gone'); document.body.style.overflow = ''; }, RM ? 50 : 1000); };
  }

  /* ---------- hero / cover ---------- */
  if (W) {
    const top = th.cover === 'toran' ? `<div class="top">${A.toran(C, 900)}</div>` : '';
    const orn = th.orn ? `<div class="orn">${A[th.orn](C)}</div>` : '';
    const inner = `${orn}<div class="bless">${esc(D.bless || 'Together with their families')}</div><h1 class="names">${esc(W.names[0])}</h1><div class="and hand">&amp;</div><h1 class="names">${esc(W.names[1])}</h1><div class="date">${esc(W.date)}</div>${W.hosts ? `<p class="hosts">${esc(W.hosts)}</p>` : ''}`;
    add(`<section class="cover">${top}<div class="inner reveal">${th.cover === 'arch' ? `<div class="framed">${A.arch(C, 420, 620)}<div class="in">${inner}</div></div>` : inner}<a class="btn" href="#events" style="margin-top:18px">${esc(D.cta || 'See the celebrations')}</a></div></section>`);
  } else {
    const art = th.hero && A[th.hero] ? A[th.hero](C) : A.heart(C);
    add(`<section class="hero"><div class="wrap"><div class="reveal"><div class="kick hand">${esc(D.kicker)}</div><h1>${esc(D.title)}</h1><p class="sub">${esc(D.sub)}</p><a class="scroll" href="#s1">${esc(D.cta || 'Scroll down ↓')}</a></div><div class="art reveal">${art}</div></div></section>`);
  }

  /* ---------- wedding events + countdown ---------- */
  const cdHTML = (id) => `<div class="cd" id="${id}"><div><b>0</b><span>Days</span></div><div><b>0</b><span>Hours</span></div><div><b>0</b><span>Mins</span></div><div><b>0</b><span>Secs</span></div></div>`;
  const runCd = (id, target, done) => { const el = $('#' + id); const tick = () => { let s = Math.max(0, Math.floor((target - Date.now()) / 1000)); const v = [Math.floor(s / 86400), Math.floor(s % 86400 / 3600), Math.floor(s % 3600 / 60), s % 60]; el.querySelectorAll('b').forEach((b, i) => { b.textContent = String(v[i]).padStart(2, '0'); }); if (s === 0 && done) done(); }; tick(); setInterval(tick, 1000); };
  const soon = (days) => { const d = new Date(); d.setDate(d.getDate() + days); d.setHours(19, 0, 0, 0); return d; };
  if (W) {
    add(`<section class="sec" id="events"><div class="wrap">${head(D.evKick || 'Save the dates', D.evTitle || 'The celebrations')}<div class="events">${W.events.map((e) => `<div class="ev reveal"><div class="nm">${esc(e.name)}</div><div class="dt">${esc(e.date)}</div><div class="tm">${esc(e.time)}</div><div class="vn">${esc(e.venue)}</div><a class="btn ghost" href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(e.venue)}" target="_blank" rel="noopener">Get directions</a></div>`).join('')}</div>${W.dress ? `<div class="dress">${W.dress.map((x) => `<span>${esc(x)}</span>`).join('')}</div>` : ''}</div></section>`);
    add(`<section class="sec"><div class="wrap">${head('Counting down', 'Until we say yes', 'The countdown to the big day')}${cdHTML('wcd')}</div></section>`);
    runCd('wcd', soon(W.inDays || 40));
  }

  /* ---------- sections ---------- */
  let n = 0;
  const S = {};
  S['Love letter'] = () => { const el = add(`<section class="sec" id="s${++n}"><div class="wrap">${head(D.letterKick || 'Open it', D.letterTitle || 'A letter for you')}<div class="letter reveal"><button class="envl" type="button" aria-label="Open the letter"><div class="bk"></div><div class="fl"></div><div class="seal">${A.heart({ ...C, a: C.g })}</div></button><p class="note">Tap the envelope</p><div class="paper"><div class="card">${esc(D.letter)}<div class="sign hand">${esc(D.sign || ('— ' + (D.from || '')))}</div></div></div></div></div></section>`);
    el.querySelector('.envl').onclick = () => { el.querySelector('.letter').classList.add('open'); sparkle(); }; };
  S['Photo gallery'] = () => add(`<section class="sec" id="s${++n}"><div class="wrap">${head(D.galKick || 'Our favourite moments', D.galTitle || 'Little pictures', 'Your photos go here, with captions we write from your story')}</div><div class="gal reveal">${(D.photos || []).map((p, i) => `<figure class="pol" style="--rt:${[-3, 2, -1.5, 3, -2.5][i % 5]}deg;margin:0"><div class="ph">${A.photo(C, p.k ?? i)}<span class="tag">Your photo</span></div><p>${esc(p.cap)}</p></figure>`).join('')}</div></section>`);
  S['Memory timeline'] = () => add(`<section class="sec" id="s${++n}"><div class="wrap">${head(D.tlKick || 'How it all happened', D.tlTitle || 'Our story so far')}<div class="tl">${(D.timeline || []).map((t) => `<div class="it reveal"><div class="when hand">${esc(t.when)}</div><h3>${esc(t.title)}</h3><p class="muted">${esc(t.text)}</p></div>`).join('')}</div></div></section>`);
  S['Countdown'] = () => { add(`<section class="sec" id="s${++n}"><div class="wrap">${head(D.cdKick || 'Almost time', D.cdTitle || 'Counting down to your day')}${cdHTML('cd' + n)}<p class="note">${esc(D.cdNote || 'When it reaches zero, a surprise message appears here.')}</p></div></section>`); runCd('cd' + n, soon(D.cdDays || 12)); };
  S['Reasons I love you'] = () => { const el = add(`<section class="sec" id="s${++n}"><div class="wrap">${head(D.rsKick || 'Tap each card', D.rsTitle || 'Reasons you are my favourite')}<div class="rs">${(D.reasons || []).map((r, i) => `<button class="flip reveal" type="button"><div class="in"><div class="f">#${i + 1}</div><div class="b">${esc(r)}</div></div></button>`).join('')}</div></div></section>`);
    el.querySelectorAll('.flip').forEach((f) => { f.onclick = () => f.classList.toggle('on'); }); };
  S["Friends' wishes wall"] = () => add(`<section class="sec" id="s${++n}"><div class="wrap">${head(D.wwKick || 'From everyone who loves you', D.wwTitle || 'The wishes wall')}<div class="wall">${(D.wishes || []).map((w, i) => `<div class="wish reveal" style="--rt:${[-1.5, 1, -.5, 1.5, 0][i % 5]}deg"><p>${esc(w.text)}</p><b>${esc(w.name)}</b></div>`).join('')}</div></div></section>`);
  S['Quiz about you two'] = () => { const qs = D.quiz || []; const el = add(`<section class="sec" id="s${++n}"><div class="wrap">${head(D.qzKick || 'How well do you know us?', D.qzTitle || 'The little quiz')}<div class="quiz reveal card"><div class="bar"><i style="width:0"></i></div><div class="q"></div><div class="opts"></div><div class="fb"></div></div></div></section>`);
    let qi = 0, score = 0; const q = el.querySelector('.q'), o = el.querySelector('.opts'), fb = el.querySelector('.fb'), bar = el.querySelector('.bar i');
    const show = () => { if (qi >= qs.length) { q.textContent = `${score} out of ${qs.length}! ${score === qs.length ? (D.qzPerfect || 'You know us by heart 💗') : (D.qzEnd || 'Close enough, we still love you 😄')}`; o.innerHTML = ''; fb.textContent = ''; bar.style.width = '100%'; sparkle(); return; }
      const it = qs[qi]; q.textContent = it.q; fb.textContent = ''; bar.style.width = (qi / qs.length * 100) + '%';
      o.innerHTML = it.opts.map((x, i) => `<button type="button" data-i="${i}">${esc(x)}</button>`).join('');
      o.querySelectorAll('button').forEach((b) => { b.onclick = () => { const ok = +b.dataset.i === it.a; b.classList.add(ok ? 'ok' : 'no'); if (ok) score++; else o.querySelector(`[data-i="${it.a}"]`).classList.add('ok'); fb.textContent = ok ? (it.yes || 'Yes! 🎉') : (it.no || 'Nope! 😄'); o.querySelectorAll('button').forEach((x) => { x.disabled = true; }); setTimeout(() => { qi++; show(); }, 1400); }; }); };
    show(); };
  S['Mini game'] = () => { const el = add(`<section class="sec" id="s${++n}"><div class="wrap">${head(D.gmKick || 'Play for a surprise', D.gmTitle || 'Catch the hearts', D.gmHint || 'Move the basket to catch 15 hearts')}<div class="game reveal"><canvas width="400" height="500"></canvas><div class="hud"><span class="sc">0 / 15</span><span class="tm">Tap Start</span></div><button class="btn st" type="button">Start</button><div class="motion"><div class="msg">${esc(D.gmWin || 'You caught every one of my hearts 💗')}</div></div></div></div></section>`);
    const cv = el.querySelector('canvas'), x2 = cv.getContext('2d'); let bx = 200, items = [], got = 0, run = false, last = 0, t0 = 0;
    const draw = () => { x2.clearRect(0, 0, 400, 500); x2.fillStyle = C.a; items.forEach((h) => { x2.save(); x2.translate(h.x, h.y); x2.scale(h.s, h.s); x2.beginPath(); x2.moveTo(0, 6); x2.bezierCurveTo(0, -6, -18, -4, -17, 6); x2.bezierCurveTo(-16, 16, -5, 21, 0, 27); x2.bezierCurveTo(5, 21, 16, 16, 17, 6); x2.bezierCurveTo(18, -4, 0, -6, 0, 6); x2.fill(); x2.restore(); });
      x2.fillStyle = C.g; x2.beginPath(); x2.roundRect ? x2.roundRect(bx - 44, 452, 88, 30, 12) : x2.rect(bx - 44, 452, 88, 30); x2.fill(); };
    const step = (t) => { if (!run) return; const dt = Math.min(50, t - (last || t)); last = t; if (Math.random() < .03) items.push({ x: 30 + Math.random() * 340, y: -20, v: 1.6 + Math.random() * 1.8, s: .8 + Math.random() * .5 });
      items.forEach((h) => { h.y += h.v * dt / 16; }); items = items.filter((h) => { if (h.y > 440 && h.y < 480 && Math.abs(h.x - bx) < 50) { got++; return false; } return h.y < 520; });
      el.querySelector('.sc').textContent = `${got} / 15`; const left = Math.max(0, 30 - Math.floor((t - t0) / 1000)); el.querySelector('.tm').textContent = left + 's';
      draw(); if (got >= 15) { run = false; el.querySelector('.motion').classList.add('done'); sparkle(); return; } if (left === 0) { run = false; el.querySelector('.tm').textContent = 'Time! Try again'; el.querySelector('.st').hidden = false; return; } requestAnimationFrame(step); };
    const mv = (e) => { const r = cv.getBoundingClientRect(); bx = Math.max(44, Math.min(356, ((e.touches ? e.touches[0].clientX : e.clientX) - r.left) / r.width * 400)); if (e.cancelable) e.preventDefault(); };
    cv.addEventListener('pointermove', mv); cv.addEventListener('touchmove', mv, { passive: false });
    el.querySelector('.st').onclick = (e) => { e.target.hidden = true; got = 0; items = []; run = true; last = 0; t0 = performance.now(); requestAnimationFrame((t) => { t0 = t; step(t); }); };
    draw(); };

  /* motion magic: on the real page they use the camera or mic offline; here, taps stand in for the move */
  const motionShell = (title, kick, vis, btn, how) => add(`<section class="sec" id="s${++n}"><div class="wrap">${head(kick, title)}<div class="motion reveal"><div class="stage"><span class="badge">✨ Motion magic</span><div class="vis">${vis}</div><button class="btn act" type="button">${btn}</button><div class="msg">${esc(D.motionReveal || 'Surprise! 💗')}</div></div><p class="how">${how}</p></div></div></section>`);
  S['Wave out the candles'] = () => {
    if (th.motionStyle === 'diyas') {
      const el = motionShell(D.motionTitle || 'Wave to light the diyas', D.motionKick || 'A blessing to begin', `<div class="diyas">${Array.from({ length: 5 }, () => `<div class="dy">${A.diya(C)}</div>`).join('')}</div>`, '👋 Wave (tap to try)', 'On the real invite, guests wave at their phone camera and the diyas light up. It works offline and nothing is recorded.');
      let i = 0; el.querySelector('.act').onclick = () => { const d = el.querySelectorAll('.dy'); if (i < d.length) d[i++].classList.add('lit'); if (i >= d.length) { el.querySelector('.motion').classList.add('done'); sparkle(); } }; return; }
    const el = motionShell(D.motionTitle || 'Wave out the candles', D.motionKick || 'Make a wish first', A.cake(C, 5), '👋 Wave (tap to try)', 'On the real page, they wave a hand at the phone camera and the candles go out one by one. It works offline and nothing is recorded.');
    let i = 0; el.querySelector('.act').onclick = () => { const f = el.querySelectorAll('.flame'); for (let k = 0; k < 2 && i < f.length; k++, i++) { f[i].classList.add('out'); const sm = el.querySelector(`[data-smoke="${f[i].dataset.flame}"]`); if (sm) { sm.style.opacity = 1; setTimeout(() => { sm.style.opacity = 0; }, 900); } } if (i >= f.length) { el.querySelector('.motion').classList.add('done'); sparkle(); el.querySelector('.act').textContent = '🎉 All out!'; } };
  };
  S['Smile to reveal'] = () => { const el = motionShell(D.motionTitle || 'Smile to reveal', D.motionKick || 'One big smile, please', `<div class="blurbox"><div class="cnt">${esc(D.smileSecret || D.motionReveal || 'You are my favourite person 💗')}</div></div><div class="ring" style="--p:0"><span>😊</span></div>`, '😊 Smile (tap to try)', 'On the real page, the phone camera sees their smile and the secret appears. It works offline and nothing is recorded.');
    let p = 0; el.querySelector('.act').onclick = () => { p = Math.min(100, p + 34); el.querySelector('.ring').style.setProperty('--p', p); if (p >= 100) { el.querySelector('.motion').classList.add('done'); sparkle(); } }; };
  S['Clap to pop'] = () => {
    if (th.motionStyle === 'petals') {
      const el = motionShell(D.motionTitle || 'Clap to shower the petals', D.motionKick || 'Give the couple a cheer', `<div style="height:180px;display:grid;place-items:center">${A.lotus(C)}</div>`, '👏 Clap (tap to try)', 'On the real invite, guests clap near their phone and petals shower down. It works offline and nothing is recorded.');
      const st = el.querySelector('.stage'); let i = 0; el.querySelector('.act').onclick = () => { for (let k = 0; k < 14; k++) { const p = document.createElement('span'); p.className = 'petal'; p.style.left = Math.random() * 100 + '%'; p.style.setProperty('--x', (Math.random() * 120 - 60) + 'px'); p.style.animationDelay = Math.random() * .5 + 's'; p.style.background = [C.g, C.a, C.b][k % 3]; st.appendChild(p); setTimeout(() => p.remove(), 3200); } if (++i >= 3) { el.querySelector('.motion').classList.add('done'); sparkle(); } }; return; }
    const el = motionShell(D.motionTitle || 'Clap to pop', D.motionKick || 'Make some noise', `<div class="bvis">${A.balloons(C).replace(/<ellipse cx="(\d+)" cy="(\d+)" rx="(\d+)" ry="([\d.]+)" fill="([^"]+)"\/>/g, '<ellipse class="balloon" cx="$1" cy="$2" rx="$3" ry="$4" fill="$5"/>')}</div>`, '👏 Clap (tap to try)', 'On the real page, they clap near the phone and the balloons pop one by one. It works offline and nothing is recorded.');
    let i = 0; el.querySelector('.act').onclick = () => { const b = el.querySelectorAll('.balloon'); if (i < b.length) b[i++].classList.add('pop'); if (i >= b.length) { el.querySelector('.motion').classList.add('done'); sparkle(); } }; };
  S['Run to unlock'] = () => { const el = motionShell(D.motionTitle || 'Run to unlock', D.motionKick || 'Earn this one', `<div class="lock">🔒</div><div class="steps"><i></i></div><p class="note sc">0 / 20 steps</p>`, '🏃 Run (tap to try)', 'On the real page, they run on the spot in front of the camera and every step counts. It works offline and nothing is recorded.');
    let s = 0; el.querySelector('.act').onclick = () => { s = Math.min(20, s + 4); el.querySelector('.steps i').style.width = s * 5 + '%'; el.querySelector('.sc').textContent = `${s} / 20 steps`; if (s >= 20) { el.querySelector('.lock').textContent = '🔓'; el.querySelector('.motion').classList.add('done'); sparkle(); } }; };

  (T.sections || []).forEach((name) => { if (S[name]) S[name](); });
  /* a small divider above every section after the first */
  const divArt = W ? A.paisley(C, 260) : svg3();
  function svg3() { return `<svg viewBox="0 0 120 20" aria-hidden="true">${[20, 60, 100].map((x, i) => `<path transform="translate(${x - 8} ${i === 1 ? 0 : 4}) scale(${i === 1 ? .5 : .35})" d="M20 0 C21.5 13 27 18.5 40 20 C27 21.5 21.5 27 20 40 C18.5 27 13 21.5 0 20 C13 18.5 18.5 13 20 0Z" fill="${C.g}"/>`).join('')}</svg>`; }
  main.querySelectorAll('section.sec').forEach((sec, i) => { if (i > 0) sec.insertAdjacentHTML('afterbegin', `<div class="div">${divArt}</div>`); });

  /* ---------- wedding RSVP ---------- */
  if (W) {
    const el = add(`<section class="sec"><div class="wrap"><div class="rsvp card reveal">${head(D.rsvpKick || 'Will you be there?', D.rsvpTitle || 'RSVP')}<p class="muted">${esc(D.rsvpText || 'Tap below to tell us on WhatsApp. We can\'t wait to celebrate with you.')}</p><p style="margin-top:20px"><button class="btn rs" type="button">💬 RSVP on WhatsApp</button></p></div></div></section>`);
    el.querySelector('.rs').onclick = () => toast('On your invite, this opens WhatsApp with a ready RSVP message to your number.');
  }

  /* ---------- finale + footer ---------- */
  add(`<section class="finale"><div class="wrap reveal"><div class="orn" style="width:90px;margin:0 auto 14px">${th.finaleArt && A[th.finaleArt] ? A[th.finaleArt](C) : A.heart(C)}</div><h2>${esc(D.finalTitle || (W ? 'See you there!' : 'Happy birthday!'))}</h2><p>${esc(D.final || '')}</p></div></section>`);
  add(`<footer class="foot">Made with ♥ on <a href="https://fromdearest.tech/?ref=madeby&amp;utm_content=template-${esc(T.id)}">Dearest</a></footer>`);

  /* ---------- preview bar ---------- */
  if (!embed) {
    const bar = document.createElement('div'); bar.className = 'pbar';
    const price = (p) => '₹' + Number(p).toLocaleString('en-IN');
    const pr = () => { const P = window.__PR; if (!P) return ''; const base = (P.active ? P.launch : P.regular)[T.occ] || 0; return price(Math.min(P.cap || 1e9, base + Math.max(0, T.count - (P.sections || 3)) * (P.extra || 50))); };
    const paint = () => { bar.innerHTML = `<div class="t"><b>${esc(T.name)} · template preview</b><span>${T.count} sections${pr() ? ' · ' + pr() : ''} · your details and photos go in</span></div><a href="/?tpl=${encodeURIComponent(T.id)}#brief">Use this template</a>`; };
    paint(); document.body.appendChild(bar);
    fetch('/api/pricing.php', { cache: 'no-store' }).then((r) => r.json()).then((d) => { if (d && d.regular) { window.__PR = d; paint(); } }).catch(() => {});
  }

  /* ---------- reveal on scroll ---------- */
  const io = 'IntersectionObserver' in window ? new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .12 }) : null;
  document.querySelectorAll('.reveal').forEach((el) => { if (io && !RM && !embed) io.observe(el); else el.classList.add('in'); });
})();
