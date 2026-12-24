/* Dearest motion magic engine (the same offline camera and microphone detection as the homepage's motion lab).
   Headless: it only reports progress (0 to 1) and done; the page that uses it draws the visuals.
   Privacy: the camera is only switched on while the device is offline, every frame is read on the device,
   nothing is recorded or sent. The trackers (for smile and run) are saved on the device first, once. */
(function () {
  var ROOT = '/';
  var SIMD = (function () { try { return WebAssembly.validate(new Uint8Array([0, 97, 115, 109, 1, 0, 0, 0, 1, 4, 1, 96, 0, 0, 3, 2, 1, 0, 10, 9, 1, 7, 0, 65, 0, 253, 15, 26, 11])); } catch (e) { return false; } })();
  var V = SIMD ? 'simd_wasm_bin' : 'wasm_bin';
  var FILES = {
    pose: [['vendor/pose/pose.js', 47089], ['vendor/pose/pose_solution_packed_assets_loader.js', 8002], ['vendor/pose/pose_solution_packed_assets.data', 2962288], ['vendor/pose/pose_web.binarypb', 1007], ['vendor/pose/pose_landmark_lite.tflite', 2819824],
      ['vendor/pose/pose_solution_' + V + '.js', 276478], ['vendor/pose/pose_solution_' + V + '.wasm', SIMD ? 6104372 : 5994571]],
    face: [['vendor/face/face_mesh.js', 64913], ['vendor/face/face_mesh_solution_packed_assets_loader.js', 8928], ['vendor/face/face_mesh_solution_packed_assets.data', 3986256], ['vendor/face/face_mesh.binarypb', 939],
      ['vendor/face/face_mesh_solution_' + V + '.js', 330166], ['vendor/face/face_mesh_solution_' + V + '.wasm', SIMD ? 6161697 : 6084312]]
  };
  var NEED = { 'Run to unlock': 'pose', 'Smile to reveal': 'face' };
  var CACHE = 'cw-ml-v1', MEM = {}, MTYPE = { js: 'text/javascript', wasm: 'application/wasm' };
  var vurl = function (p) { return MEM[p] || ROOT + p; };
  var stream = null, audio = null, trk = {};

  function supported() { return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia) && !!window.WebAssembly; }

  /* 1. save the tracker files on the device (only the motions that need one) */
  function prepare(kind, onProgress) {
    var set = FILES[NEED[kind]];
    if (!set) { onProgress && onProgress(1); return Promise.resolve(); }
    var total = set.reduce(function (a, f) { return a + f[1]; }, 0), got = 0;
    var cacheP = (window.caches ? caches.open(CACHE).catch(function () { return null; }) : Promise.resolve(null));
    return cacheP.then(function (cache) {
      return set.reduce(function (chain, f) {
        return chain.then(function () {
          var path = f[0], size = f[1];
          if (MEM[path]) { got += size; onProgress && onProgress(got / total); return; }
          var url = new URL(ROOT + path, location.href).href;
          return (cache ? cache.match(url).catch(function () { return null; }) : Promise.resolve(null)).then(function (r) {
            if (r) return r;
            return fetch(url, { cache: 'no-cache' }).then(function (r2) { if (!r2.ok) throw new Error(path); if (cache) { try { cache.put(url, r2.clone()); } catch (e) {} } return r2; });
          }).then(function (r) { return r.arrayBuffer(); }).then(function (buf) {
            MEM[path] = URL.createObjectURL(new Blob([buf], { type: MTYPE[path.split('.').pop()] || 'application/octet-stream' }));
            got += size; onProgress && onProgress(got / total);
          });
        });
      }, Promise.resolve());
    });
  }

  /* 2. camera and microphone, only while offline */
  function askCam(video) {
    if (navigator.onLine) return Promise.reject(new Error('online'));
    return navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: false } })
      .then(function (s) { stream = s; video.srcObject = s; video.muted = true; video.setAttribute('playsinline', ''); return video.play().catch(function () {}); });
  }
  function stopCam(video) {
    if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
    if (video) video.srcObject = null;
    if (audio) { try { audio.ctx.close(); } catch (e) {} audio = null; }
  }

  function getAudio() {
    if (audio) return audio;
    var ctx = new (window.AudioContext || window.webkitAudioContext)();
    var src = ctx.createMediaStreamSource(stream), an = ctx.createAnalyser(); an.fftSize = 1024; an.smoothingTimeConstant = 0.2; src.connect(an);
    audio = { ctx: ctx, an: an, t: new Float32Array(an.fftSize), f: new Float32Array(an.frequencyBinCount) }; return audio;
  }
  function hear() {
    var a = getAudio(), s = 0, i; a.an.getFloatTimeDomainData(a.t); for (i = 0; i < a.t.length; i++) s += a.t[i] * a.t[i]; var rms = Math.sqrt(s / a.t.length);
    a.an.getFloatFrequencyData(a.f); var lg = 0, ar = 0, n = 0, hi = 0, cut = Math.round(2000 / (a.ctx.sampleRate / a.an.fftSize));
    for (i = 2; i < 200; i++) { var p = Math.pow(10, a.f[i] / 10) + 1e-12; lg += Math.log(p); ar += p; n++; if (i >= cut) hi += p; }
    return { rms: rms, flat: Math.exp(lg / n) / (ar / n), hf: hi / ar };
  }
  function loadScript(src) { return new Promise(function (ok, no) { var s = document.createElement('script'); s.src = src; s.onload = ok; s.onerror = no; document.head.appendChild(s); }); }
  function getPose() { if (trk.pose) return Promise.resolve(trk.pose); return loadScript(vurl('vendor/pose/pose.js')).then(function () {
    var p = new window.Pose({ locateFile: function (f) { return vurl('vendor/pose/' + f); } }); p.setOptions({ modelComplexity: 0, smoothLandmarks: true, minDetectionConfidence: 0.5, minTrackingConfidence: 0.5 }); return p.initialize().then(function () { return (trk.pose = p); }); }); }
  function getFace() { if (trk.face) return Promise.resolve(trk.face); return loadScript(vurl('vendor/face/face_mesh.js')).then(function () {
    var f = new window.FaceMesh({ locateFile: function (x) { return vurl('vendor/face/' + x); } }); f.setOptions({ maxNumFaces: 1, refineLandmarks: false, minDetectionConfidence: 0.5, minTrackingConfidence: 0.5 }); return f.initialize().then(function () { return (trk.face = f); }); }); }

  /* 3. the four motions. cb: { progress(v 0..1), done(), hint(text) }. Returns a stop function. */
  function start(kind, video, cb) {
    var live = true, loop = 0, stop = function () { live = false; cancelAnimationFrame(loop); };
    var prog = cb.progress || function () {}, hint = cb.hint || function () {}, fin = cb.done || function () {};
    var feed = function (model) { var busy = false; var go = function () { if (!live) return; if (!busy && video.readyState >= 2) { busy = true; model.send({ image: video }).catch(function () {}).then(function () { busy = false; }); } loop = requestAnimationFrame(go); }; loop = requestAnimationFrame(go); };

    if (kind === 'Wave out the candles') {   /* counts how much of a tiny 48x36 picture moves between frames */
      var W = 48, H = 36, cv = document.createElement('canvas'); cv.width = W; cv.height = H; var g = cv.getContext('2d', { willReadFrequently: true });
      var prev = null, floor = 0, cal = 0, t0 = performance.now(), last = t0, acc = 0, out = 0, N = 5, lv = 0, vt = -1;
      hint('Hold still for a second…');
      var step = function (now) {
        if (!live) return;
        if (video.readyState >= 2 && video.currentTime !== vt) {
          vt = video.currentTime; var dt = Math.min(0.2, (now - last) / 1000); last = now;
          g.drawImage(video, 0, 0, W, H); var d = g.getImageData(0, 0, W, H).data, cur = new Uint8Array(W * H);
          for (var i = 0, j = 0; i < d.length; i += 4, j++) cur[j] = (d[i] * 3 + d[i + 1] * 4 + d[i + 2]) >> 3;
          if (prev) {
            var moved = 0; for (j = 0; j < cur.length; j++) if (Math.abs(cur[j] - prev[j]) > 26) moved++;
            var m = moved / cur.length;
            if (now - t0 < 900) { floor += m; cal++; }
            else {
              if (cal) { floor = Math.min(0.08, floor / cal); cal = 0; hint('Now wave at your phone! 👋'); }
              lv = lv * 0.7 + Math.min(1, Math.max(0, (m - floor) / 0.16)) * 0.3;
              if (lv > 0.25 && out < N) { acc += dt; if (acc > 0.22) { acc = 0; out++; prog(out / N); if (out >= N) { hint('All out!'); fin(); stop(); return; } } }
            }
          }
          prev = cur;
        }
        loop = requestAnimationFrame(step);
      };
      loop = requestAnimationFrame(step);
    } else if (kind === 'Clap to pop') {   /* microphone: a sharp, loud, noisy sound is a clap */
      var a0 = performance.now(), fl = 0, c = 0, pv = 0, lastClap = 0, n = 0;
      getAudio(); try { audio.ctx.resume(); } catch (e) {}
      hint('Stay quiet for a second…');
      var cstep = function (now) {
        if (!live) return;
        var h = hear();
        if (now - a0 < 900) { fl += h.rms; c++; pv = h.rms; loop = requestAnimationFrame(cstep); return; }
        if (c) { fl = Math.max(0.004, fl / c); c = 0; hint('Clap! 👏'); }
        if (n < 5 && h.rms > Math.max(fl * 7, 0.07) && h.rms > pv * 2.2 && h.flat > 0.2 && h.hf > 0.3 && now - lastClap > 260) {
          lastClap = now; n++; prog(n / 5); if (n >= 5) { hint('All popped!'); fin(); stop(); return; }
        }
        pv = pv * 0.6 + h.rms * 0.4; loop = requestAnimationFrame(cstep);
      };
      loop = requestAnimationFrame(cstep);
    } else if (kind === 'Run to unlock') {   /* body tracking: alternating knee lifts are steps */
      hint('Loading the motion tracker…');
      getPose().then(function (p) {
        if (!live) return; hint('Stand back so your knees are in view, then jog on the spot!');
        var legs = [{ h: 23, k: 25, base: 0, up: false }, { h: 24, k: 26, base: 0, up: false }], lastLeg = -1, lastT = -1e9, steps = 0, GOAL = 30;
        p.onResults(function (r) {
          if (!live) return; var l = r.poseLandmarks, t = performance.now();
          var vis = function (i) { return l && l[i] && (l[i].visibility == null || l[i].visibility > 0.65); };
          if (!l || ![23, 24, 25, 26].every(vis)) { hint('Step back so your knees are in view'); return; }
          hint('Jog on the spot, knees up! 🏃');
          var rr = legs.map(function (g2) { var dd = l[g2.k].y - l[g2.h].y; g2.base = Math.max(g2.base * 0.997, dd); return g2.base > 0.04 ? dd / g2.base : 1; });
          for (var i = 0; i < 2; i++) { var g2 = legs[i]; if (!g2.up && rr[i] < 0.8 && rr[1 - i] > 0.9) { g2.up = true; if (lastLeg !== i && t - lastT > 180) { steps++; lastLeg = i; lastT = t; prog(Math.min(1, steps / GOAL)); if (steps >= GOAL) { hint('Unlocked!'); fin(); stop(); return; } } } else if (g2.up && rr[i] > 0.92) g2.up = false; }
        });
        feed(p);
      }).catch(function () { hint('The tracker could not start on this phone.'); });
    } else if (kind === 'Smile to reveal') {   /* face tracking: mouth width against face width, compared with a straight face */
      hint('Loading the face tracker…');
      getFace().then(function (f) {
        if (!live) return; hint('Straight face, please…');
        var base = 0, bn = 0, s0 = performance.now(), held = 0, lt = s0;
        f.onResults(function (r) {
          if (!live) return; var m = r.multiFaceLandmarks && r.multiFaceLandmarks[0], now = performance.now(), dt = (now - lt) / 1000; lt = now;
          if (!m) { hint('Bring your face into view'); return; }
          var ar = (video.videoWidth || 4) / (video.videoHeight || 3), dist = function (p1, p2) { return Math.hypot((p1.x - p2.x) * ar, p1.y - p2.y); };
          var ratio = dist(m[61], m[291]) / dist(m[234], m[454]);
          if (now - s0 < 1400) { base += ratio; bn++; return; }
          if (bn) { base /= bn; bn = 0; hint('Now give your biggest smile! 😁'); }
          var s = Math.max(0, Math.min(1, (ratio / base - 1) / 0.16)); prog(s * 0.95);
          held = s >= 1 ? held + dt : Math.max(0, held - dt); if (held > 0.6) { prog(1); hint('Revealed!'); fin(); stop(); }
        });
        feed(f);
      }).catch(function () { hint('The tracker could not start on this phone.'); });
    }
    return stop;
  }

  window.DearestMotion = { supported: supported, prepare: prepare, askCam: askCam, stopCam: stopCam, start: start, needsTracker: function (k) { return !!NEED[k]; } };
})();
