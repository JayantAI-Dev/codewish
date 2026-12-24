<?php
/* Wish Week checkout and review.
   POST action=create  (form + optional photo) -> saves the wish privately, opens a Razorpay order
   POST action=verify  (JSON: Razorpay success response) -> confirms payment; status wishes go live, secret ones wait for review
   GET  action=review&ref&k  -> owner page to read a secret wish; POST action=approve|decline from that page */
declare(strict_types=1);
require __DIR__ . '/wishlib.php';
$isJson = str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
$in = $isJson ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : $_REQUEST;
$action = (string)($in['action'] ?? '');

/* ---------- owner review (from the link in the owner email) ---------- */
if ($action === 'review' || $action === 'approve' || $action === 'decline') {
  $ref = (string)($in['ref'] ?? ''); $k = (string)($in['k'] ?? '');
  $w = wish_load($ref);
  header('Content-Type: text/html; charset=utf-8'); header('X-Robots-Tag: noindex'); header('Referrer-Policy: no-referrer');
  if (!$w || !hash_equals(wish_key($ref, 'review'), $k)) { http_response_code(403); exit('This review link is not valid.'); }
  $msg = '';
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['approve', 'decline'], true)) {
    $res = wish_lock($ref, function () use ($ref, $action) {
      $w = wish_load($ref);
      if ($w['status'] !== 'review') return [$w, 'Already handled: this wish is ' . $w['status'] . '.'];
      if ($action === 'approve') { $w['status'] = 'sent'; $w['approved_at'] = time(); $w['sent_via'] = wish_deliver_secret($w); wish_save($w); return [$w, 'Sent ✓ (' . implode(', ', $w['sent_via']) . ')']; }
      $w['status'] = 'declined'; $w['declined_at'] = time(); $w['decline_note'] = clean((string)($_POST['note'] ?? ''), 300); wish_save($w);
      send_mail($w['email'], 'About your secret wish', mail_layout('We couldn\'t send this one',
        '<p style="margin:0">Thank you for making a wish with Dearest. Our team read your secret wish for <b>' . h($w['to']) . '</b> and decided not to send it' . ($w['decline_note'] !== '' ? ': ' . h($w['decline_note']) : '.') . '</p><p style="margin:12px 0 0">You\'ll get a full refund of ₹' . wish_total($w) . ' to your original payment method within 5–7 working days. Just reply to this email if you have any questions.</p>',
        '', '', ['kicker' => 'Dearest Wish Week', 'pre' => 'We could not send your secret wish. A full refund is on its way.']));
      return [$w, 'Declined. The customer was told a full refund is coming. ⚠️ Refund ₹' . wish_total($w) . ' in Razorpay (payment ' . ($w['payment_id'] ?? '?') . ').'];
    });
    [$w, $msg] = $res;
  }
  $L = fn($a, $b) => $b !== '' && $b !== [] ? '<tr><th>' . h($a) . '</th><td>' . (is_array($b) ? h(implode("\n", $b)) : h($b)) . '</td></tr>' : '';
  $mins = $w['paid_at'] ? max(0, 240 - (int)((time() - (int)$w['paid_at']) / 60)) : 0;
  echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><title>Review wish ' . h($w['ref']) . '</title><style>body{font:16px/1.5 system-ui,sans-serif;max-width:640px;margin:0 auto;padding:20px;color:#2a0d18;background:#fffaf6}h1{font-size:22px;color:#5b1230}table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #f0d9cc;border-radius:12px;overflow:hidden}th,td{text-align:left;padding:10px;border-top:1px solid #f0d9cc;vertical-align:top;white-space:pre-wrap}th{width:32%;color:#6b4a55;font-weight:600}.m{padding:12px;border-radius:12px;background:#e9f7ee;font-weight:600;margin:12px 0}form{display:inline}button{font:700 16px system-ui;border:0;border-radius:99px;padding:14px 22px;cursor:pointer;margin:16px 8px 0 0}.ok{background:#1f5c3b;color:#fff}.no{background:#fff;color:#a3174a;box-shadow:inset 0 0 0 2px #a3174a}input{width:100%;padding:10px;border:1px solid #ddd;border-radius:10px;margin-top:8px;font:15px system-ui}a{color:#a3174a}</style>'
    . '<h1>🤫 Secret wish ' . h($w['ref']) . '</h1>' . ($msg ? '<div class="m">' . h($msg) . '</div>' : '')
    . '<p>Status: <b>' . h($w['status']) . '</b>' . ($w['status'] === 'review' ? ' · about ' . $mins . ' min left of the 4-hour promise' : '') . ' · <a href="' . h(wish_url($w)) . '" target="_blank">open the page</a></p><table>'
    . $L('For', $w['to']) . $L('Send to', trim(($w['r_email'] ?? '') . "\n" . ($w['r_phone'] ?? ''))) . $L('Greeting', $w['greeting']) . $L('Hint', $w['hint'] ?? '') . $L('Wish', $w['message']) . $L('Wishes', $w['wishes']) . $L('Gift', $w['gift']) . $L('Lantern', $w['lantern']) . $L('Scratch card', $w['scratch'] ?? '') . $L('Smile to reveal', $w['smile'] ?? '') . $L('Stars prize', $w['stars'] ?? '') . $L('Photo caption', $w['photoCaption'])
    . $L('Photo', $w['photo'] ? 'Yes (see the page)' : '') . $L('From (hidden)', $w['name'] . "\n" . $w['email'] . "\n" . $w['phone']) . $L('Video', !empty($w['video']) ? 'Yes · make and email it' : '') . '</table>'
    . ($w['status'] === 'review' ? '<form method="post"><input type="hidden" name="action" value="approve"><input type="hidden" name="ref" value="' . h($w['ref']) . '"><input type="hidden" name="k" value="' . h($k) . '"><button class="ok">✓ Approve &amp; send now</button></form>'
      . '<form method="post" onsubmit="return confirm(\'Decline and tell the customer they will be refunded?\')"><input type="hidden" name="action" value="decline"><input type="hidden" name="ref" value="' . h($w['ref']) . '"><input type="hidden" name="k" value="' . h($k) . '"><input name="note" maxlength="300" placeholder="Reason for the customer (optional)"><button class="no">Decline &amp; refund</button></form>' : '');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST', 405);

/* ---------- step 2: payment confirmed in the browser ---------- */
if ($action === 'verify') {
  rate_limit('wishverify', 30, 600);
  $ref = (string)($in['ref'] ?? ''); $oid = (string)($in['razorpay_order_id'] ?? ''); $pid = (string)($in['razorpay_payment_id'] ?? ''); $sig = (string)($in['razorpay_signature'] ?? '');
  $w = wish_load($ref);
  if (!$w) fail('Wish not found', 404);
  if (($w['rzp_order_id'] ?? '') !== $oid || !rzp_signature_ok($oid, $pid, $sig)) fail('We could not verify this payment. If money was deducted, email hello@fromdearest.tech and we will sort it out.', 400);
  try { $w = wish_mark_paid($ref, $oid, $pid); } catch (RuntimeException $e) { fail('Something went wrong. Please contact us.', 500); }
  json_out(['ok' => true, 'ref' => $ref, 'url' => wish_url($w), 'door' => $w['door'], 'to' => $w['to'], 'email' => $w['email'], 'greeting' => $w['greeting'], 'video' => !empty($w['video'])]);
}

/* ---------- step 1: the form ---------- */
if ($action !== 'create') fail('Unknown action');
if (!cfg('rzp_key_id')) fail('Payments are not set up yet. Please try again soon.', 503);
if (trim((string)($_POST['website'] ?? '')) !== '' || (isset($_POST['elapsed']) && (int)$_POST['elapsed'] < 4000)) fail('Something went wrong. Please refresh the page and try again.');
rate_limit('wish', 10, 3600, 'Too many wishes from this connection. Please wait a while and try again, or email hello@fromdearest.tech.');
$open = (string)cfg('wish_open_from', '2026-12-24'); $close = (string)cfg('wish_open_until', '2027-01-01');
$today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
if ($today < $open || $today > $close) fail('Dearest Wish Week runs from 25 December to 1 January.');

$p = fn(string $k, int $max = 200) => clean((string)($_POST[$k] ?? ''), $max);
$door = $p('door', 10) === 'secret' ? 'secret' : 'status';
if ($door === 'secret' && time() < wish_secret_opens()) fail('Secret wishes open at 12 AM on 25 December. You can make a status wish right now!');
$design = in_array($p('design', 20), WISH_DESIGNS, true) ? $p('design', 20) : 'snow';
$greeting = in_array($p('greeting', 60), WISH_GREETINGS, true) ? $p('greeting', 60) : 'Merry Christmas';
$to = $p('to', 40); $from = $door === 'secret' ? '' : $p('from', 40);
$message = clean((string)($_POST['message'] ?? ''), 280);
$secs = array_values(array_unique(array_filter((array)($_POST['sections'] ?? []), fn($s) => is_string($s) && isset(WISH_SECTIONS[$s]))));
$wishes = in_array('wishes', $secs, true) ? array_slice(array_values(array_filter(array_map(fn($l) => clean($l, 80), explode("\n", (string)($_POST['wishes'] ?? ''))))), 0, 5) : [];
$gift = in_array('gift', $secs, true) ? $p('gift', 120) : '';
$lantern = in_array('lantern', $secs, true) ? $p('lantern', 120) : '';
$cap = in_array('photo', $secs, true) ? $p('photoCaption', 40) : '';
$hint = $door === 'secret' ? $p('hint', 80) : '';
$scratch = in_array('scratch', $secs, true) ? $p('scratch', 120) : ''; $smile = in_array('smile', $secs, true) ? $p('smile', 120) : ''; $stars = in_array('stars', $secs, true) ? $p('stars', 120) : '';
$name = $p('name', 80); $email = strtolower($p('email', 120)); $phone = $p('phone', 30);
$rEmail = $door === 'secret' ? strtolower($p('r_email', 120)) : ''; $rPhone = $door === 'secret' ? $p('r_phone', 20) : '';
$okMail = fn($e) => (bool)filter_var($e, FILTER_VALIDATE_EMAIL) && preg_match('/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i', $e);
$digits = fn($s) => strlen(preg_replace('/\D/', '', $s));

if ($door === 'secret' && mb_strlen($to) < 2) fail('Please add their name.');
if (mb_strlen($message) < 10) fail('Please write your wish (at least a few words).');
if ($door === 'status' && mb_strlen($from) < 2) fail('Please add how to sign it.');
if (count($secs) !== 2) fail('Please pick 2 magic sections.');
if (in_array('wishes', $secs, true) && !$wishes) fail('Please add at least one wish for the wishes section.');
if (in_array('gift', $secs, true) && mb_strlen($gift) < 2) fail("Please add what's inside the gift.");
if (in_array('lantern', $secs, true) && mb_strlen($lantern) < 2) fail('Please add the wish on the lantern.');
if (in_array('scratch', $secs, true) && mb_strlen($scratch) < 2) fail('Please add the message under the scratch card.');
if (in_array('smile', $secs, true) && mb_strlen($smile) < 2) fail('Please add the message they see when they smile.');
if (in_array('stars', $secs, true) && mb_strlen($stars) < 2) fail('Please add the message they win by catching the stars.');
if ($door === 'secret') {
  if ($rEmail !== '' && !$okMail($rEmail)) fail('Please check their email address.');
  if ($rPhone !== '' && ($digits($rPhone) < 10 || $digits($rPhone) > 15)) fail('Please check their WhatsApp number.');
  if ($rEmail === '' && $rPhone === '') fail('Please add their email or WhatsApp number so we can send it.');
  if ($rEmail !== '' && $rEmail === $email) fail("Their email can't be the same as yours.");
}
if (mb_strlen($name) < 2 || !preg_match('/\p{L}/u', $name)) fail('Please add your name.');
if (!$okMail($email)) fail('Please add a valid email. Your receipt is sent there.');
if ($digits($phone) < 10 || $digits($phone) > 15) fail('Please add your WhatsApp number.');
if (($_POST['agree'] ?? '') !== '1') fail('Please tick the box to agree.');

$ref = wish_new_ref(); $dir = wish_path($ref); mkdir($dir, 0700, true);
$photo = '';
if (in_array('photo', $secs, true)) {
  $f = $_FILES['photo'] ?? null;
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $f['size'] > IMG_MAX_BYTES) { @rmdir($dir); fail('Please choose a photo (JPG, PNG or WebP, up to 6 MB).'); }
  $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])] ?? '';
  if ($ext === '' || !move_uploaded_file($f['tmp_name'], "$dir/photo.$ext")) { @rmdir($dir); fail('Please upload the photo as JPG, PNG or WebP.'); }
  $photo = "photo.$ext";
}
$short = ['Merry Christmas' => 'christmas', 'Happy New Year 2027' => 'new-year', 'Merry Christmas & Happy New Year' => 'christmas-new-year', "Season's Greetings" => 'wishes'][$greeting];
$slugBase = $door === 'secret' ? 'for ' . $to : preg_replace('/^(the|from)\s+/i', '', $from) . ' ' . $short;
$w = ['ref' => $ref, 'created' => time(), 'status' => 'created', 'door' => $door, 'design' => $design, 'greeting' => $greeting, 'to' => $to, 'from' => $from, 'message' => $message,
  'sections' => $secs, 'wishes' => $wishes, 'gift' => $gift, 'hint' => $hint, 'lantern' => $lantern, 'scratch' => $scratch, 'smile' => $smile, 'stars' => $stars, 'photo' => $photo, 'photoCaption' => $cap, 'video' => ($_POST['video'] ?? '') === '1',
  'name' => $name, 'email' => $email, 'phone' => $phone, 'r_email' => $rEmail, 'r_phone' => $rPhone, 'ip_hash' => substr(hash('sha256', client_ip()), 0, 12)];
$w['slug'] = wish_claim_slug($slugBase, $ref, $door === 'secret');
$w['amount'] = wish_total($w);
try {
  $rz = rzp('POST', 'orders', ['amount' => $w['amount'] * 100, 'currency' => 'INR', 'receipt' => $ref, 'notes' => ['ref' => $ref, 'kind' => 'wish', 'door' => $door]]);
} catch (RuntimeException $e) { fail('We could not start the payment. Please try again in a minute.', 502); }
$w['rzp_order_id'] = $rz['id'];
wish_save($w);
json_out(['ok' => true, 'ref' => $ref, 'url' => wish_url($w), 'amount' => $w['amount'], 'key' => cfg('rzp_key_id'), 'rzp_order_id' => $rz['id'],
  'prefill' => ['name' => $name, 'email' => $email, 'contact' => $phone]]);
