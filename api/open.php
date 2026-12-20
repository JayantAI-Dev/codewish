<?php
/* "Open the page" link from the customer's emails. The first real visit starts the 2-hour window for changes and refunds.
   GET shows a tiny page that records the open with a POST from the browser, then goes to the page.
   Email link-scanners fetch links but don't run the script, so they can't start the window by accident. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
$in = $_SERVER['REQUEST_METHOD'] === 'POST' ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : $_GET;
$ref = (string)($in['o'] ?? ''); $k = (string)($in['k'] ?? '');
$o = preg_match('/^D\d{6}-[A-F0-9]{6}$/', $ref) ? load_order($ref) : null;
$valid = $o && preg_match('/^[a-f0-9]{16}$/', $k) && hash_equals(open_key($o), $k);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!$valid) fail('Not found', 404);
  if (($o['status'] ?? '') === 'delivered' && empty($o['first_opened']))
    with_lock($ref, function () use ($ref) { $o = load_order($ref); if ($o && empty($o['first_opened'])) { $o['first_opened'] = time(); save_order($o); } });
  json_out(['ok' => true]);
}
header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer'); header('X-Robots-Tag: noindex');
if (!$valid) { header('Location: ' . SITE . '/', true, 302); exit; }
$dest = page_url($o);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Opening your page…</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#fff0e6;color:#5b1230;font:17px/1.5 Georgia,serif}</style></head>
<body><p>Opening your page… 💌</p>
<script>
(function(){var go=function(){location.replace(<?= json_encode($dest) ?>)};
try{fetch('/api/open.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({o:<?= json_encode($ref) ?>,k:<?= json_encode($k) ?>}),keepalive:true}).then(go,go);setTimeout(go,1500)}catch(e){go()}})();
</script><noscript><a href="<?= h($dest) ?>">Open the page</a></noscript></body></html>
