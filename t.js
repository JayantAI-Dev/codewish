/* Dearest visit counter: no cookies, no personal data. Counts page views and two steps (form started, payment opened). */
(function () {
  try {
    if (navigator.webdriver) return;
    var send = function (o) {
      var b = JSON.stringify(o);
      if (navigator.sendBeacon) navigator.sendBeacon('/api/hit.php', new Blob([b], { type: 'text/plain' }));
      else fetch('/api/hit.php', { method: 'POST', body: b, keepalive: true, credentials: 'omit' });
    };
    var u = new URL(window.__dlu || location.href), q = u.searchParams;
    window.__dsrc = { ref: q.get('ref') || '', us: q.get('utm_source') || '', r: document.referrer || '' };
    send({ e: 'view', p: u.pathname, r: document.referrer || '', ref: q.get('ref') || '', us: q.get('utm_source') || '' });
    var done = {};
    window.dearestStep = function (e) { if (done[e]) return; done[e] = 1; send({ e: e, p: location.pathname }); };
  } catch (x) {}
})();
