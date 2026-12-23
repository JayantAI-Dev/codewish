/* Dearest template art: original SVG illustrations drawn in code, coloured from the page theme.
   Every function returns an SVG string. c = colours {a: accent, b: second accent, s: soft, i: ink, p: paper, g: gold}. */
(function () {
  const R = (n) => Math.round(n * 10) / 10;
  let seed = 11; const rnd = () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
  const svg = (w, h, body, extra = '') => `<svg viewBox="0 0 ${w} ${h}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" ${extra}>${body}</svg>`;
  const heartPath = (x, y, s) => `M${x} ${y + s * .3} C${x} ${y - s * .35} ${x - s} ${y - s * .25} ${x - s * .95} ${y + s * .3} C${x - s * .9} ${y + s * .75} ${x - s * .3} ${y + s * 1.05} ${x} ${y + s * 1.35} C${x + s * .3} ${y + s * 1.05} ${x + s * .9} ${y + s * .75} ${x + s * .95} ${y + s * .3} C${x + s} ${y - s * .25} ${x} ${y - s * .35} ${x} ${y + s * .3}Z`;
  const A = {};

  A.heart = (c, s = 1) => svg(120, 116, `<path d="M60 40 C43 8 1 24 17 64 C27 88 50 100 60 110 C70 100 93 88 103 64 C119 24 77 8 60 40Z" fill="${c.a}"/><path d="M45 30 C35 26 25 34 27 44" fill="none" stroke="#fff" stroke-width="3.4" stroke-linecap="round" opacity=".6"/>`);

  /* balloons cluster */
  A.balloons = (c) => {
    const cols = [c.a, c.b, c.s, c.g || c.b, c.a];
    const pos = [[150, 120, 52], [92, 150, 46], [205, 168, 44], [128, 205, 40], [180, 236, 34]];
    let b = '';
    pos.forEach(([x, y, r], i) => {
      b += `<path d="M${x} ${y + r * 1.15} C${x - 8} ${y + r * 1.8} ${160 + (i - 2) * 6} ${330} ${150 + (i - 2) * 4} 380" fill="none" stroke="${c.i}" stroke-opacity=".35" stroke-width="2"/>`;
      b += `<ellipse cx="${x}" cy="${y}" rx="${r}" ry="${r * 1.17}" fill="${cols[i]}"/><path d="M${x - 6} ${y + r * 1.15} l6 9 l6 -9z" fill="${cols[i]}"/>`;
      b += `<ellipse cx="${x - r * .38}" cy="${y - r * .45}" rx="${r * .16}" ry="${r * .3}" fill="#fff" opacity=".45" transform="rotate(-25 ${x - r * .38} ${y - r * .45})"/>`;
    });
    return svg(300, 390, b);
  };

  /* layered cake with candles; data-flame on flames for the wave demo */
  A.cake = (c, n = 5) => {
    let b = `<ellipse cx="160" cy="352" rx="140" ry="16" fill="${c.i}" opacity=".12"/>`;
    b += `<rect x="40" y="236" width="240" height="112" rx="18" fill="${c.a}"/><path d="M40 262 q20 22 40 0 t40 0 t40 0 t40 0 t40 0 t40 0 v-8 q0-18-18-18 h-204 q-18 0-18 18z" fill="${c.p}"/>`;
    b += `<rect x="78" y="160" width="164" height="84" rx="16" fill="${c.b}"/><path d="M78 182 q16 18 33 0 t33 0 t33 0 t33 0 t33 0 v-6 q0-16-16-16 h-132 q-16 0-16 16z" fill="${c.p}"/>`;
    for (let i = 0; i < 9; i++) b += `<circle cx="${62 + i * 25}" cy="306" r="5" fill="${c.p}" opacity=".9"/>`;
    for (let i = 0; i < n; i++) {
      const x = 100 + i * (120 / (n - 1 || 1));
      b += `<rect x="${x - 5}" y="112" width="10" height="50" rx="4" fill="${i % 2 ? c.s : c.p}" stroke="${c.i}" stroke-opacity=".15"/>`;
      b += `<g class="flame" data-flame="${i}"><ellipse cx="${x}" cy="98" rx="9" ry="16" fill="#ffb238"/><ellipse cx="${x}" cy="102" rx="4.5" ry="9" fill="#fff3c4"/></g>`;
      b += `<path class="smoke" data-smoke="${i}" d="M${x} 90 q-8 -14 0 -26 q8 -12 0 -24" fill="none" stroke="${c.i}" stroke-opacity=".25" stroke-width="3" stroke-linecap="round" style="opacity:0"/>`;
    }
    return svg(320, 372, b);
  };

  A.gift = (c) => svg(220, 220, `<rect x="30" y="86" width="160" height="114" rx="10" fill="${c.a}"/><rect x="20" y="62" width="180" height="38" rx="8" fill="${c.b}"/><rect x="98" y="62" width="24" height="138" fill="${c.p}"/><path d="M110 62 C80 20 40 40 70 62 Z M110 62 C140 20 180 40 150 62 Z" fill="none" stroke="${c.p}" stroke-width="10" stroke-linejoin="round"/>`);

  A.star = (c, col) => svg(40, 40, `<path d="M20 2 l4.5 12.5 13 1 -10 8.5 3.3 13 -10.8 -7.2 -10.8 7.2 3.3 -13 -10 -8.5 13 -1z" fill="${col || c.g || c.a}"/>`);
  A.sparkle = (c, col) => svg(40, 40, `<path d="M20 0 C21.5 13 27 18.5 40 20 C27 21.5 21.5 27 20 40 C18.5 27 13 21.5 0 20 C13 18.5 18.5 13 20 0Z" fill="${col || c.g || c.a}"/>`);

  A.moon = (c) => svg(200, 200, `<circle cx="100" cy="100" r="70" fill="${c.g || '#ffe7a3'}"/><circle cx="130" cy="78" r="64" fill="${c.bg || '#0f1030'}"/><circle cx="62" cy="118" r="7" fill="${c.i}" opacity=".08"/>`);

  /* marigold flower and garland (toran) */
  A.marigold = (c, r = 18, x = 20, y = 20) => {
    let b = '';
    for (let k = 3; k >= 1; k--) for (let i = 0; i < 14; i++) {
      const a = i / 14 * Math.PI * 2 + k * .3, rr = r * k / 3;
      b += `<ellipse cx="${R(x + Math.cos(a) * rr * .55)}" cy="${R(y + Math.sin(a) * rr * .55)}" rx="${R(rr * .42)}" ry="${R(rr * .26)}" transform="rotate(${R(a * 57.3)} ${R(x + Math.cos(a) * rr * .55)} ${R(y + Math.sin(a) * rr * .55)})" fill="${k === 3 ? '#e8890c' : k === 2 ? '#f6a21a' : '#ffc23a'}"/>`;
    }
    return b + `<circle cx="${x}" cy="${y}" r="${R(r * .18)}" fill="#c96a05"/>`;
  };
  A.toran = (c, w = 600) => {
    let b = `<path d="M0 6 Q${w / 2} 40 ${w} 6" fill="none" stroke="${c.leaf || '#3d7a3a'}" stroke-width="4"/>`;
    const n = Math.round(w / 46);
    for (let i = 0; i <= n; i++) {
      const x = i * w / n, y = 6 + Math.sin(i / n * Math.PI) * 30;
      b += `<path d="M${R(x)} ${R(y)} l0 ${30 + (i % 2) * 18}" stroke="${c.leaf || '#3d7a3a'}" stroke-width="2"/>`;
      b += A.marigold(c, 12, R(x), R(y + 30 + (i % 2) * 18) + 8);
      b += `<path d="M${R(x - 10)} ${R(y + 6)} q10 22 20 0 q-10 -6 -20 0z" fill="${c.leaf || '#3d7a3a'}"/>`;
    }
    return svg(w, 110, b, 'preserveAspectRatio="none"');
  };
  A.garlandStrand = (c, h = 260) => { let b = ''; for (let y = 14; y < h; y += 22) b += A.marigold(c, 11, 14, y); return svg(28, h, b); };

  /* diya lamp */
  A.diya = (c) => svg(120, 110, `<g class="diya-flame"><ellipse cx="60" cy="38" rx="11" ry="22" fill="#ffb238"/><ellipse cx="60" cy="44" rx="5" ry="11" fill="#fff3c4"/></g><path d="M10 64 Q60 112 110 64 Q60 76 10 64Z" fill="${c.g || '#d79a2b'}"/><path d="M10 64 Q60 76 110 64 Q100 58 60 60 Q20 58 10 64Z" fill="${c.a}"/><path d="M60 56 v6" stroke="#5a3a10" stroke-width="3"/>`);

  /* kalash */
  A.kalash = (c) => svg(160, 200, `<path d="M40 70 Q20 120 46 160 Q80 190 114 160 Q140 120 120 70Z" fill="${c.g || '#d79a2b'}"/><rect x="48" y="58" width="64" height="16" rx="6" fill="${c.a}"/><path d="M80 58 C60 40 46 22 60 8 C70 26 78 32 80 58 C82 32 90 26 100 8 C114 22 100 40 80 58Z" fill="${c.leaf || '#3d7a3a'}"/><circle cx="80" cy="44" r="14" fill="#9a5a1a"/><path d="M44 112 Q80 130 116 112" fill="none" stroke="${c.a}" stroke-width="6"/><circle cx="80" cy="140" r="8" fill="${c.a}"/>`);

  /* scalloped arch frame (mandap / jharokha) */
  A.arch = (c, w = 320, h = 420, fill = 'none') => {
    const r = w / 2 - 20;
    let b = `<path d="M20 ${h} V${r + 40} A${r} ${r} 0 0 1 ${w - 20} ${r + 40} V${h}" fill="${fill}" stroke="${c.g || c.a}" stroke-width="5"/>`;
    b += `<path d="M38 ${h} V${r + 44} A${r - 18} ${r - 18} 0 0 1 ${w - 38} ${r + 44} V${h}" fill="none" stroke="${c.g || c.a}" stroke-width="2" stroke-dasharray="2 7" stroke-linecap="round"/>`;
    for (let i = 0; i <= 12; i++) { const a = Math.PI + i / 12 * Math.PI, x = w / 2 + Math.cos(a) * (r + 6), y = r + 40 + Math.sin(a) * (r + 6); b += `<circle cx="${R(x)}" cy="${R(y)}" r="6" fill="${c.g || c.a}"/>`; }
    b += `<path d="M${w / 2 - 14} 26 q14 -26 28 0 q-14 12 -28 0z" fill="${c.g || c.a}"/>`;
    return svg(w, h + 2, b);
  };

  /* lotus */
  A.lotus = (c) => svg(200, 120, `<path d="M100 110 C70 90 64 50 100 14 C136 50 130 90 100 110Z" fill="${c.a}"/><path d="M100 110 C60 104 30 80 26 46 C66 50 92 74 100 110Z" fill="${c.b}"/><path d="M100 110 C140 104 170 80 174 46 C134 50 108 74 100 110Z" fill="${c.b}"/><path d="M100 112 C64 112 24 104 6 86 C40 78 80 92 100 112Z M100 112 C136 112 176 104 194 86 C160 78 120 92 100 112Z" fill="${c.s}"/>`);

  /* paisley border strip */
  A.paisley = (c, w = 600) => { let b = ''; for (let x = 20; x < w; x += 60) b += `<path d="M${x} 30 c0 -16 18 -22 26 -10 c8 12 -2 30 -20 30 c-14 0 -24 -14 -16 -26" fill="none" stroke="${c.g || c.a}" stroke-width="2.5"/><circle cx="${x + 10}" cy="30" r="3" fill="${c.g || c.a}"/>`; return svg(w, 60, b, 'preserveAspectRatio="none"'); };

  /* peacock feather */
  A.feather = (c) => svg(80, 220, `<path d="M40 216 C38 150 40 80 40 10" stroke="${c.leaf || '#2c6e5a'}" stroke-width="2.5" fill="none"/>${Array.from({ length: 14 }, (_, i) => `<path d="M40 ${200 - i * 12} q${-18 - i} -6 -${22 + i} -18 M40 ${200 - i * 12} q${18 + i} -6 ${22 + i} -18" stroke="${c.leaf || '#2c6e5a'}" stroke-width="1.5" fill="none" opacity=".8"/>`).join('')}<ellipse cx="40" cy="40" rx="24" ry="32" fill="#1f7a6d"/><ellipse cx="40" cy="44" rx="15" ry="20" fill="#d9a227"/><ellipse cx="40" cy="47" rx="9" ry="12" fill="#1c3f8f"/><ellipse cx="40" cy="49" rx="4" ry="6" fill="#0b1a3a"/>`);

  /* jasmine string */
  A.jasmine = (c, h = 240) => { let b = `<path d="M14 0 V${h}" stroke="${c.leaf || '#3d7a3a'}" stroke-width="1.5"/>`; for (let y = 10; y < h; y += 16) b += `<g transform="translate(14 ${y}) rotate(${(y * 7) % 60})"><ellipse rx="7" ry="3.5" fill="#fffdf3"/><ellipse rx="3.5" ry="7" fill="#fffdf3"/><circle r="2" fill="#f2e6a8"/></g>`; return svg(28, h, b); };

  /* banana leaf */
  A.leaf = (c) => svg(120, 300, `<path d="M60 300 C20 220 10 120 60 0 C110 120 100 220 60 300Z" fill="${c.leaf || '#2f7a3b'}"/><path d="M60 300 V0" stroke="#bfe3a8" stroke-width="2"/>${Array.from({ length: 14 }, (_, i) => `<path d="M60 ${280 - i * 19} l-34 -22 M60 ${280 - i * 19} l34 -22" stroke="#bfe3a8" stroke-width="1" opacity=".6"/>`).join('')}`);

  /* temple bell */
  A.bell = (c) => svg(80, 140, `<path d="M40 0 V30" stroke="${c.g || '#c9922a'}" stroke-width="3"/><path d="M14 100 C14 60 22 34 40 34 C58 34 66 60 66 100 Z" fill="${c.g || '#c9922a'}"/><rect x="8" y="98" width="64" height="8" rx="4" fill="#a8741d"/><circle cx="40" cy="116" r="7" fill="#a8741d"/>`);

  /* fairy lights strand */
  A.lights = (c, w = 600) => { let b = `<path d="M0 10 Q${w / 4} 50 ${w / 2} 14 T${w} 14" fill="none" stroke="${c.i}" stroke-opacity=".35" stroke-width="2"/>`; const n = 16; for (let i = 0; i <= n; i++) { const t = i / n, x = t * w, y = t < .5 ? 10 + Math.sin(t * 2 * Math.PI) * 26 : 14 + Math.sin((t - .5) * 2 * Math.PI) * 22; b += `<circle class="bulb" cx="${R(x)}" cy="${R(y + 10)}" r="6" fill="${[c.g || '#ffd76a', c.s, '#fff4c9'][i % 3]}" style="animation-delay:${(i % 5) * .3}s"/>`; } return svg(w, 60, b, 'preserveAspectRatio="none"'); };

  /* roses / florals */
  A.rose = (c, x = 40, y = 40, r = 26, col) => { col = col || c.a; return `<circle cx="${x}" cy="${y}" r="${r}" fill="${col}"/><path d="M${x - r * .6} ${y} a${r * .6} ${r * .6} 0 1 1 ${r * 1.1} ${r * .1} a${r * .4} ${r * .4} 0 1 1 -${r * .7} -${r * .3} a${r * .22} ${r * .22} 0 1 1 ${r * .4} ${r * .1}" fill="none" stroke="#fff" stroke-opacity=".45" stroke-width="${R(r * .09)}" stroke-linecap="round"/>`; };
  A.bouquet = (c) => { let b = ''; [[70, 120, 40, c.a], [130, 100, 46, c.b], [190, 128, 38, c.s], [110, 160, 34, c.s], [160, 170, 36, c.a]].forEach(([x, y, r, col]) => { b += `<path d="M${x} ${y} q${(x - 130) * .3} 50 ${130 - x} 120" stroke="${c.leaf || '#5a8a5a'}" stroke-width="4" fill="none"/>`; }); [[50, 150], [210, 150], [90, 70], [180, 70]].forEach(([x, y]) => { b += `<ellipse cx="${x}" cy="${y}" rx="26" ry="11" transform="rotate(${x < 130 ? -35 : 35} ${x} ${y})" fill="${c.leaf || '#7ea57e'}"/>`; }); [[70, 120, 40, c.a], [130, 100, 46, c.b], [190, 128, 38, c.s], [110, 160, 34, c.s], [160, 170, 36, c.a]].forEach(([x, y, r, col]) => { b += A.rose(c, x, y, r, col); }); return svg(260, 300, b); };

  /* polaroid "photo" scenes, used in demos where a customer's photo will go */
  const scene = (c, k) => {
    const sky = [c.s, c.b, '#ffe2c4', '#cfe7f5', c.p][k % 5];
    const bits = [
      `<circle cx="150" cy="60" r="24" fill="#ffd36e"/><path d="M0 150 Q60 100 120 140 T240 120 V200 H0Z" fill="${c.b}"/><path d="M0 170 Q80 140 160 168 T240 160 V200 H0Z" fill="${c.a}"/>`,
      `<rect x="20" y="70" width="34" height="90" fill="${c.a}" opacity=".7"/><rect x="62" y="40" width="40" height="120" fill="${c.b}"/><rect x="110" y="86" width="30" height="74" fill="${c.a}"/><rect x="148" y="56" width="44" height="104" fill="${c.i}" opacity=".5"/><rect x="198" y="96" width="26" height="64" fill="${c.b}"/><circle cx="190" cy="30" r="12" fill="#fff"/>`,
      `<rect x="70" y="96" width="44" height="48" rx="6" fill="#fff"/><path d="M114 108 q16 0 16 12 q0 12 -16 12" fill="none" stroke="#fff" stroke-width="6"/><rect x="132" y="96" width="44" height="48" rx="6" fill="#fff" opacity=".85"/><path d="M84 86 q4 -14 0 -24 M150 86 q4 -14 0 -24" stroke="${c.i}" stroke-opacity=".3" stroke-width="3" fill="none"/><rect x="40" y="144" width="170" height="10" rx="5" fill="${c.i}" opacity=".25"/>`,
      `<path d="M0 160 L60 80 L110 140 L160 60 L240 160Z" fill="${c.b}"/><path d="M160 60 L180 86 L146 82Z" fill="#fff"/><circle cx="60" cy="40" r="16" fill="#fff"/><path d="M0 170 H240 V200 H0Z" fill="${c.a}" opacity=".6"/>`,
      `<path d="M0 140 Q120 110 240 140 V200 H0Z" fill="#5fb0d4"/><path d="M0 162 Q120 140 240 162 V200 H0Z" fill="#f3d9a4"/><circle cx="182" cy="66" r="26" fill="#ffb46b"/><path d="M40 140 V90 q14 -10 30 0" stroke="#5a8a3a" stroke-width="6" fill="none"/>`,
      `<path d="${heartPath(120, 60, 52)}" fill="${c.a}"/><circle cx="60" cy="50" r="6" fill="#fff"/><circle cx="190" cy="140" r="8" fill="#fff"/>`
    ];
    return svg(240, 200, `<rect width="240" height="200" fill="${sky}"/>${bits[k % bits.length]}`, 'preserveAspectRatio="xMidYMid slice"');
  };
  A.photo = scene;

  window.DA = A;
})();
