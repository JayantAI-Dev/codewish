<?php
/* Dearest order system: shared helpers.
   Secrets and customer data live OUTSIDE public_html, in ../private (next to public_html). */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

const BASE_PRICE = 149;      // rupees, includes 3 sections
const BASE_SECTIONS = 3;
const EXTRA_PRICE = 50;      // rupees per extra section
const REVISION_PRICE = 50;   // rupees per revision after the free ones
const FREE_REVISIONS = 3;
const SECTIONS = ["Photo gallery","Love letter","Memory timeline","Countdown","Background music","Mini game","Quiz about you two","Reasons I love you","Friends' wishes wall","Blow out the candles","Smile to reveal","Clap to pop","Run to unlock"];
const OCCASIONS = ["Birthday surprise","Proposal","Anniversary","Best friend","Apology","Farewell & thank you","Wedding invite","Something else"];
const GALLERY = "Photo gallery";
const GALLERY_MAX = 4;
const IMG_MAX_BYTES = 6 * 1024 * 1024;
const MUSIC_MAX_BYTES = 10 * 1024 * 1024;
const SITE = 'https://fromdearest.tech';

function priv_dir(): string { return dirname(__DIR__, 2) . '/private'; }
function orders_dir(): string { $d = priv_dir() . '/orders'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }
function public_dir(): string { return dirname(__DIR__); }

function cfg(string $k, $default = null) {
  static $c = null;
  if ($c === null) { $f = priv_dir() . '/secrets.php'; $c = is_file($f) ? (require $f) : []; }
  return $c[$k] ?? $default;
}

function json_out($data, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  exit;
}
function fail(string $msg, int $code = 400): void { json_out(['ok' => false, 'error' => $msg], $code); }

function price_for(int $n): int { return BASE_PRICE + EXTRA_PRICE * max(0, $n - BASE_SECTIONS); }

const VIBES = ['Fun and playful','Romantic','Emotional and heartfelt','Elegant and minimal','Surprise me'];
const REF_SOURCES = ['Instagram','WhatsApp','A friend or family','Google search','YouTube','Saw a Dearest page','Referral link','Other'];

/* Strip control characters (keeps line breaks and tabs) and stray HTML tags from customer text. */
function clean(string $s, int $max): string {
  $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{200B}-\x{200F}\x{202A}-\x{202E}]/u', '', $s) ?? '';
  $s = strip_tags($s);
  return trim(mb_substr($s, 0, $max));
}

/* ---------- abuse protection ---------- */
function client_ip(): string {
  $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
  $fwd = trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
  return $fwd !== '' && filter_var($fwd, FILTER_VALIDATE_IP) ? "$ip|$fwd" : $ip;
}
/* Allow at most $max hits per $window seconds for this visitor (and 20x that for everyone together). */
function rate_limit(string $bucket, int $max, int $window, string $msg = 'Too many attempts. Please wait a few minutes and try again.'): void {
  $d = priv_dir() . '/ratelimit'; if (!is_dir($d)) @mkdir($d, 0700, true);
  foreach ([[$bucket . '|' . client_ip(), $max], [$bucket . '|ALL', $max * 20]] as [$key, $lim]) {
    $f = "$d/" . hash('sha256', $key) . '.json';
    $h = fopen($f, 'c+'); if (!$h) continue; flock($h, LOCK_EX);
    $now = time(); $hits = array_values(array_filter(json_decode((string)stream_get_contents($h), true) ?: [], fn($t) => $t > $now - $window));
    $over = count($hits) >= $lim;
    if (!$over) $hits[] = $now;
    ftruncate($h, 0); rewind($h); fwrite($h, json_encode($hits)); flock($h, LOCK_UN); fclose($h);
    if ($over) { header('Retry-After: ' . $window); fail($msg, 429); }
  }
  if (mt_rand(1, 200) === 1) foreach (glob("$d/*.json") ?: [] as $x) if (filemtime($x) < time() - 86400) @unlink($x);
}

/* ---------- settings (changed from the admin dashboard) ---------- */
function settings(): array { $f = priv_dir() . '/settings.json'; return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : []; }
function save_settings(array $s): void { $f = priv_dir() . '/settings.json'; file_put_contents("$f.tmp", json_encode($s, JSON_PRETTY_PRINT), LOCK_EX); rename("$f.tmp", $f); @chmod($f, 0600); }
function owner_emails(): array {
  $list = settings()['alert_emails'] ?? preg_split('/[\s,;]+/', (string)cfg('owner_email', ''));
  return array_values(array_unique(array_filter($list, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
}
function notify_owner(string $subject, string $html): void { foreach (owner_emails() as $e) send_mail($e, $subject, $html); }

/* ---------- slugs (page addresses) ---------- */
const RESERVED = ['api','assets','vendor','brand','revise','private','index','sw','wp-admin','wp-content','wp-includes','wp-json','admin','login','cgi-bin','order','orders','thanks','terms','privacy','refunds','delivery','contact','about','arya-mallika','adesh-rashmi','stories','404','dashboard','setup','test','www','mail','email','static','files','uploads','checkout','pay','payment'];
function slugify(string $s): string {
  $s = strtolower(trim($s));
  $s = preg_replace('/[^a-z0-9]+/', '-', $s);
  $s = trim((string)$s, '-');
  return substr($s, 0, 40);
}
function slug_taken(string $slug, string $exceptRef = ''): bool {
  if ($slug === '' || strlen($slug) < 3 || in_array($slug, RESERVED, true)) return true;
  foreach (scandir(public_dir()) ?: [] as $e) if (strtolower($e) === $slug) return true;
  foreach (glob(orders_dir() . '/*/order.json') ?: [] as $f) {
    $o = json_decode((string)file_get_contents($f), true) ?: [];
    if (($o['ref'] ?? '') === $exceptRef || ($o['slug'] ?? '') !== $slug) continue;
    $fresh = (time() - (int)($o['created'] ?? 0)) < 3600;
    if (($o['status'] ?? '') !== 'created' || $fresh) return true;
  }
  return false;
}
function free_slug(string $base): string {
  $base = slugify($base) ?: 'dearest-page';
  if (strlen($base) < 3) $base .= '-page';
  if (!slug_taken($base)) return $base;
  for ($i = 2; $i < 500; $i++) { $s = substr($base, 0, 34) . '-' . $i; if (!slug_taken($s)) return $s; }
  return $base . '-' . bin2hex(random_bytes(3));
}

/* ---------- order storage ---------- */
function new_ref(): string { return 'D' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); }
function order_path(string $ref): string {
  if (!preg_match('/^D\d{6}-[A-F0-9]{6}$/', $ref)) fail('Unknown order', 404);
  return orders_dir() . '/' . $ref;
}
function load_order(string $ref): ?array {
  $f = order_path($ref) . '/order.json';
  return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: null) : null;
}
function save_order(array $o): void {
  $d = order_path($o['ref']); if (!is_dir($d)) mkdir($d, 0700, true);
  $tmp = "$d/order.json.tmp";
  file_put_contents($tmp, json_encode($o, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
  rename($tmp, "$d/order.json");
}
function with_lock(string $ref, callable $fn) {
  $h = fopen(order_path($ref) . '/.lock', 'c'); flock($h, LOCK_EX);
  try { return $fn(); } finally { flock($h, LOCK_UN); fclose($h); }
}
function find_by_rzp(string $rzpOrderId): ?array {
  foreach (glob(orders_dir() . '/*/order.json') ?: [] as $f) {
    $o = json_decode((string)file_get_contents($f), true) ?: [];
    if (($o['rzp_order_id'] ?? '') === $rzpOrderId) return $o;
    foreach ($o['revisions'] ?? [] as $r) if (($r['rzp_order_id'] ?? '') === $rzpOrderId) return $o;
  }
  return null;
}

/* ---------- Razorpay ---------- */
function rzp(string $method, string $path, ?array $body = null): array {
  if (cfg('mock')) return ['id' => 'order_' . bin2hex(random_bytes(7))];   // local tests only
  $ch = curl_init('https://api.razorpay.com/v1/' . $path);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 20,
    CURLOPT_USERPWD => cfg('rzp_key_id') . ':' . cfg('rzp_key_secret'), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
  if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
  $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode((string)$res, true) ?: [];
  if ($code >= 300) { error_log("razorpay $path $code $res"); throw new RuntimeException('Payment service error'); }
  return $j;
}
function rzp_signature_ok(string $orderId, string $paymentId, string $sig): bool {
  $calc = hash_hmac('sha256', $orderId . '|' . $paymentId, (string)cfg('rzp_key_secret'));
  return $sig !== '' && hash_equals($calc, $sig);
}

/* ---------- email ---------- */
function send_mail(string $to, string $subject, string $html): bool {
  $from = cfg('mail_from', 'hello@fromdearest.tech');
  $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: Dearest <$from>\r\nReply-To: $from\r\n";
  if ($m = cfg('mock')) { @mkdir("$m/_mail", 0777, true); file_put_contents("$m/_mail/" . microtime(true) . '.html', "To: $to\nSubject: $subject\n\n$html"); return true; }
  $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, $headers, '-f' . $from);
  if (!$ok) error_log("mail failed to $to: $subject");
  return $ok;
}
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function mail_layout(string $title, string $body, string $btnText = '', string $btnUrl = ''): string {
  $btn = $btnUrl ? '<p style="margin:28px 0"><a href="' . h($btnUrl) . '" style="background:#5b1230;color:#fff;text-decoration:none;padding:14px 26px;border-radius:99px;font-weight:700;display:inline-block">' . h($btnText) . '</a></p>' : '';
  return '<!doctype html><html><body style="margin:0;background:#fff0e6;font-family:Arial,Helvetica,sans-serif;color:#2a0d18">'
    . '<div style="max-width:560px;margin:0 auto;padding:28px 18px"><div style="background:#fffaf6;border-radius:20px;padding:30px 26px;border:1px solid #f0d9cc">'
    . '<p style="margin:0 0 6px;font-size:14px;color:#a3174a;font-weight:700">Dearest</p>'
    . '<h1 style="margin:0 0 16px;font-family:Georgia,serif;font-weight:normal;font-size:26px;line-height:1.25">' . h($title) . '</h1>'
    . '<div style="font-size:16px;line-height:1.6">' . $body . '</div>' . $btn
    . '<p style="margin:26px 0 0;font-size:13px;color:#6b4a55">Feelings, powered by motion. · <a href="' . SITE . '" style="color:#a3174a">fromdearest.tech</a><br>Just reply to this email if you need anything.</p>'
    . '</div></div></body></html>';
}
function revise_url(array $o): string { return SITE . '/revise/?o=' . rawurlencode($o['ref']) . '&t=' . rawurlencode($o['token']); }

/* ---------- GitHub (private orders repo) ---------- */
function gh(string $method, string $path, ?array $body = null, bool $raw = false) {
  if ($m = cfg('mock')) {   // local tests only: a folder stands in for the repo
    if ($method === 'GET' && str_starts_with($path, 'contents/')) { $f = "$m/" . substr($path, 9); return is_file($f) ? file_get_contents($f) : null; }
    return null;
  }
  $ch = curl_init('https://api.github.com/repos/' . cfg('github_repo') . '/' . $path);
  $hdr = ['Authorization: Bearer ' . cfg('github_token'), 'User-Agent: dearest-orders', 'X-GitHub-Api-Version: 2022-11-28',
    'Accept: ' . ($raw ? 'application/vnd.github.raw' : 'application/vnd.github+json')];
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 60, CURLOPT_HTTPHEADER => $hdr]);
  if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
  $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($code === 404) return null;
  if ($code >= 300) throw new RuntimeException("GitHub $method $path: $code " . substr((string)$res, 0, 300));
  return $raw ? $res : json_decode((string)$res, true);
}
/* Commit several files in one commit. $files: repoPath => local file path OR ['content' => string] */
function gh_commit(array $files, string $message): void {
  if ($m = cfg('mock')) { foreach ($files as $p => $src) { @mkdir(dirname("$m/$p"), 0777, true); file_put_contents("$m/$p", is_array($src) ? $src['content'] : file_get_contents($src)); } return; }
  $ref = gh('GET', 'git/ref/heads/main');
  $head = $ref['object']['sha'];
  $base = gh('GET', "git/commits/$head")['tree']['sha'];
  $tree = [];
  foreach ($files as $path => $src) {
    $data = is_array($src) ? $src['content'] : file_get_contents($src);
    $blob = gh('POST', 'git/blobs', ['content' => base64_encode((string)$data), 'encoding' => 'base64']);
    $tree[] = ['path' => $path, 'mode' => '100644', 'type' => 'blob', 'sha' => $blob['sha']];
  }
  $t = gh('POST', 'git/trees', ['base_tree' => $base, 'tree' => $tree]);
  $c = gh('POST', 'git/commits', ['message' => $message, 'tree' => $t['sha'], 'parents' => [$head]]);
  gh('PATCH', 'git/refs/heads/main', ['sha' => $c['sha']]);
}

/* What the builder sees: everything except internal payment/token fields. */
function public_brief(array $o): array {
  $keep = ['ref','created','name','occasion','occasion_other','recipient','needed_by','vibe','sections','section_notes','story','slug','files','music','amount','revisions'];
  $b = array_intersect_key($o, array_flip($keep));
  $b['url'] = SITE . '/' . $o['slug'] . '/';
  $b['revisions'] = array_map(fn($r) => array_intersect_key($r, array_flip(['n','text','created','paid'])),
    array_values(array_filter($o['revisions'] ?? [], fn($r) => in_array($r['status'] ?? '', ['requested','synced','done','emailed'], true))));
  return $b;
}

/* ---------- after a successful payment (called by verify.php and webhook.php; safe to call twice) ---------- */
function mark_paid(string $ref, string $rzpOrderId, string $paymentId): array {
  return with_lock($ref, function () use ($ref, $rzpOrderId, $paymentId) {
    $o = load_order($ref); if (!$o) throw new RuntimeException('Order not found');
    if (($o['rzp_order_id'] ?? '') === $rzpOrderId) {
      if ($o['status'] === 'created') {
        $o['status'] = 'paid'; $o['paid_at'] = time(); $o['payment_id'] = $paymentId; save_order($o);
        $url = SITE . '/' . $o['slug'] . '/';
        send_mail($o['email'], 'We have your Dearest order, ' . $o['name'] . '!', mail_layout(
          'Your request has been received',
          '<p>Hi ' . h($o['name']) . ', thank you! Payment of <b>₹' . $o['amount'] . '</b> is confirmed and your page for <b>' . h($o['recipient']) . '</b> is now being made.</p>'
          . '<p>You will receive another email with the link as soon as it is ready, within 24 to 48 hours and usually much sooner.</p>'
          . '<p style="background:#fff0e6;border-radius:12px;padding:14px 16px;font-size:15px">Order: <b>' . h($ref) . '</b><br>Page address: <b>' . h($url) . '</b><br>Sections: ' . h(implode(', ', $o['sections'])) . '</p>'
          . '<p>After it is delivered you can ask for up to ' . FREE_REVISIONS . ' rounds of changes for free. Extra rounds are ₹' . REVISION_PRICE . ' each.</p>'));
        $src = trim(($o['ref_source'] ?? '') . (($o['ref_detail'] ?? '') !== '' ? ' · ' . $o['ref_detail'] : ''));
        notify_owner("💰 New order $ref: ₹{$o['amount']} for {$o['recipient']}", mail_layout('New paid order',
          '<p><b>' . h($o['name']) . '</b> (' . h($o['email']) . ', ' . h($o['phone']) . ') ordered a <b>' . h($o['occasion']) . '</b> page for <b>' . h($o['recipient']) . '</b>.</p><p>Address: ' . h($url) . '<br>Needed by: ' . h($o['needed_by']) . '<br>Sections: ' . h(implode(', ', $o['sections'])) . '<br>Came from: ' . h($src ?: 'not given') . '</p><p>It will be picked up by the builder automatically.</p>',
          'Open dashboard', SITE . '/admin/'));
      }
      return $o;
    }
    foreach (array_keys($o['revisions']) as $i) {
      $r = $o['revisions'][$i];
      if (($r['rzp_order_id'] ?? '') === $rzpOrderId && $r['status'] === 'awaiting_payment') {
        $r['status'] = 'requested'; $r['paid'] = true; $r['payment_id'] = $paymentId;
        $o['revisions'][$i] = $r; save_order($o); revision_ack($o, $r);
      }
    }
    return $o;
  });
}
function revision_ack(array $o, array $r): void {
  send_mail($o['email'], 'We got your changes for ' . $o['recipient'] . "'s page", mail_layout('Your changes are on their way',
    '<p>Hi ' . h($o['name']) . ', we received revision #' . $r['n'] . ' and will update your page soon. You will get an email as soon as it is live.</p>'
    . '<p style="background:#fff0e6;border-radius:12px;padding:14px 16px;font-size:15px;white-space:pre-wrap">' . h($r['text']) . '</p>'));
  notify_owner("✏️ Revision #{$r['n']} requested: {$o['ref']}" . (!empty($r['paid']) ? ' (paid ₹' . REVISION_PRICE . ')' : ' (free)'), mail_layout('Change requested',
    '<p><b>' . h($o['name']) . '</b> asked for a change to ' . h(SITE . '/' . $o['slug'] . '/') . ':</p><p style="background:#fff0e6;border-radius:12px;padding:14px 16px;font-size:15px;white-space:pre-wrap">' . h($r['text']) . '</p>',
    'Open dashboard', SITE . '/admin/'));
}
/* Owner-facing view of an order for the admin dashboard (no tokens or secrets except the revise link). */
function admin_row(array $o): array {
  $st = $o['status'] ?? 'created';
  $revs = $o['revisions'] ?? [];
  $paidRevs = count(array_filter($revs, fn($r) => !empty($r['paid'])));
  $revPending = count(array_filter($revs, fn($r) => in_array($r['status'] ?? '', ['requested','synced'], true)));
  if (!empty($o['refunded'])) { $g = 'refunded'; $label = 'Refunded'; }
  elseif ($st === 'created') { $g = 'unpaid'; $label = time() - (int)$o['created'] < 7200 ? 'Awaiting payment' : 'Payment not completed'; }
  elseif ($st === 'abandoned') { $g = 'unpaid'; $label = 'Abandoned'; }
  elseif (in_array($st, ['paid','synced'], true)) { $g = !empty($o['needs_help']) ? 'failed' : 'progress'; $label = $g === 'failed' ? 'Needs attention' : ($st === 'paid' ? 'Paid, queued' : 'Being built'); }
  else { $g = 'delivered'; $label = $revPending ? 'Revision in progress' : 'Delivered'; }
  $paid = !empty($o['paid_at']);
  $revenue = empty($o['refunded']) && $paid ? (int)$o['amount'] + $paidRevs * REVISION_PRICE : 0;
  $late = in_array($g, ['progress','failed'], true) && ($o['needed_by'] ?? '9999') < date('Y-m-d');
  return ['ref'=>$o['ref'],'created'=>$o['created'],'paid_at'=>$o['paid_at'] ?? null,'delivered_at'=>$o['delivered_at'] ?? null,
    'group'=>$g,'label'=>$label,'late'=>$late,'needs_help'=>$o['needs_help'] ?? null,'refunded'=>!empty($o['refunded']),
    'name'=>$o['name'],'email'=>$o['email'],'phone'=>$o['phone'],'occasion'=>$o['occasion'],'occasion_other'=>$o['occasion_other'] ?? '',
    'recipient'=>$o['recipient'],'needed_by'=>$o['needed_by'],'vibe'=>$o['vibe'] ?? '','sections'=>$o['sections'],'story'=>$o['story'],
    'photos'=>count($o['files'] ?? []),'music'=>!empty($o['music']),'slug'=>$o['slug'],'url'=>SITE . '/' . $o['slug'] . '/',
    'amount'=>(int)$o['amount'],'revenue'=>$revenue,'payment_id'=>$o['payment_id'] ?? null,
    'ref_source'=>$o['ref_source'] ?? '','ref_detail'=>$o['ref_detail'] ?? '','landing'=>$o['landing'] ?? '',
    'revisions'=>array_map(fn($r) => ['n'=>$r['n'],'text'=>$r['text'],'created'=>$r['created'],'paid'=>!empty($r['paid']),'status'=>$r['status']], $revs),
    'revise_url'=>$paid ? revise_url($o) : null];
}
