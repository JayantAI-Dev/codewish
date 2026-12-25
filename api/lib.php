<?php
/* Dearest order system: shared helpers.
   Secrets and customer data live OUTSIDE public_html, in ../private (next to public_html). */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

const BASE_PRICE = 149;      // rupees, includes 3 sections
const WEDDING_PRICE = 499;   // wedding invite: invite essentials (events + maps, countdown, RSVP) + 3 sections
const WEDDING = 'Wedding invite';
const WEDDING_EVENTS = ['Haldi','Mehendi','Sangeet','Engagement','Wedding','Reception','Cocktail','Puja','Other'];
const BASE_SECTIONS = 3;
const EXTRA_PRICE = 50;      // rupees per extra section
const REVISION_PRICE = 49;   // rupees per revision after the free ones
const CHANGE_WINDOW = 2 * 3600;   // changes and refund requests: for 2 hours from when the customer first opens their delivered page
const CHANGE_AUTOSTART = 24 * 3600; // if they never open it, the 2 hours start automatically 24 hours after delivery
/* When the 2-hour window starts: the first time the customer opens the page from their email (or 24 h after delivery, whichever is first). 0 = not started yet. */
function change_start(array $o): int {
  if (empty($o['delivered_at'])) return 0;
  $auto = (int)$o['delivered_at'] + CHANGE_AUTOSTART;
  if (!empty($o['first_opened'])) return min((int)$o['first_opened'], $auto);
  return time() >= $auto ? $auto : 0;
}
function change_deadline(array $o): int { $s = change_start($o); return $s ? $s + CHANGE_WINDOW : 0; }
function changes_open(array $o): bool {
  if (($o['status'] ?? '') !== 'delivered' || empty($o['delivered_at'])) return false;
  $d = change_deadline($o); return $d === 0 || time() <= $d;
}
/* Link in the customer's emails: records the first open (starting the 2-hour window), then shows the page. Uses its own key, so sharing it gives no access to changes. */
function open_key(array $o): string { return substr(hash_hmac('sha256', 'open|' . $o['ref'], $o['token']), 0, 16); }
function open_url(array $o): string { return SITE . '/api/open.php?o=' . rawurlencode($o['ref']) . '&k=' . open_key($o); }
function ist_time(int $t): string { return (new DateTimeImmutable('@' . $t))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('g:i a, j M'); }
const FREE_REVISIONS = 3;
const SECTIONS = ["Photo gallery","Love letter","Memory timeline","Countdown","Background music","Mini game","Quiz about you two","Reasons I love you","Friends' wishes wall","Wave out the candles","Smile to reveal","Clap to pop","Run to unlock","Something else"];   // keep this order: photo fields are numbered by it
const OCCASIONS = ["Birthday surprise","Proposal","Anniversary","Best friend","Apology","Farewell & thank you","Wedding invite","Congratulations","Something else"];
const CONGRATS_FOR = ["Graduation / finishing studies","Great exam results","New job or promotion","Baby shower","New baby","New home","Engagement","Retirement","Big win or achievement"];
const GALLERY = "Photo gallery";
const GALLERY_MAX = 4;
const IMG_MAX_BYTES = 6 * 1024 * 1024;
const MUSIC_MAX_BYTES = 10 * 1024 * 1024;
const REF_VIDEO_MAX_BYTES = 20 * 1024 * 1024;   // screen recordings of designs they like
const REF_MAX = 6;                              // design references (screenshots / recordings)
const VIDEO_ADDON = 199;
const COUNTDOWN_DAY = 49;   // countdown add-on: rupees per day after the first (one surprise unlocks each day)
const COUNTDOWN_MIN = 2; const COUNTDOWN_MAX = 14;                        // wedding invites: MP4 video invite, emailed with the link
const SITE = 'https://fromdearest.tech';

function priv_dir(): string {
  $up = dirname(__DIR__, 2);
  /* a copy inside another site's public_html (e.g. a staging subdomain in public_html/staging) keeps its private files next to public_html, never inside it */
  if (basename($up) === 'public_html') return dirname($up) . '/private-staging';
  return $up . '/private';
}
function orders_dir(): string { $d = priv_dir() . '/orders'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }
function public_dir(): string { return dirname(__DIR__); }

function cfg(string $k, $default = null) {
  static $c = null;
  if ($c === null) { $f = priv_dir() . '/secrets.php'; if (function_exists('opcache_invalidate')) @opcache_invalidate($f, true); $c = is_file($f) ? (require $f) : []; if (!is_array($c)) $c = []; }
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

/* Starting price per occasion (includes 3 sections). LAUNCH prices apply to the first LAUNCH_SPOTS paid orders from LAUNCH_FROM. */
const PRICE_REGULAR = ['Birthday surprise' => 199, 'Best friend' => 199, 'Apology' => 199, 'Farewell & thank you' => 199, 'Congratulations' => 199,
  'Anniversary' => 499, 'Proposal' => 499, 'Wedding invite' => 1499, 'Something else' => 299];
const PRICE_LAUNCH = ['Birthday surprise' => 149, 'Best friend' => 149, 'Apology' => 149, 'Farewell & thank you' => 149, 'Congratulations' => 149,
  'Anniversary' => 249, 'Proposal' => 249, 'Wedding invite' => 999, 'Something else' => 299];
const PRICE_CAP = 1999;                 // no page costs more than this, however many sections
const LAUNCH_SPOTS = 10;
const LAUNCH_FROM = 1797773400;         // Sun 20 Dec 2026, 7:00 pm IST
/* How many launch-price spots are still open: counts paid (not refunded) launch-price orders since the launch. */
function launch_left(): int {
  static $left = null; if ($left !== null) return $left;
  $used = 0;
  foreach (glob(orders_dir() . '/*/order.json') ?: [] as $f) {
    $o = json_decode((string)@file_get_contents($f), true) ?: [];
    if (!empty($o['launch']) && !empty($o['paid_at']) && $o['paid_at'] >= LAUNCH_FROM && empty($o['refunded'])) $used++;
  }
  return $left = max(0, LAUNCH_SPOTS - $used);
}
function price_base(string $occasion, ?bool $launch = null): int {
  $launch ??= launch_left() > 0;
  return ($launch ? PRICE_LAUNCH : PRICE_REGULAR)[$occasion] ?? PRICE_REGULAR['Something else'];
}
function price_for(int $n, string $occasion = '', ?bool $launch = null): int {
  return min(PRICE_CAP, price_base($occasion, $launch) + EXTRA_PRICE * max(0, $n - BASE_SECTIONS));
}

const MUSIC_WHEN = ['As the page opens','After a game or reveal','When a section appears','At the very end','You decide'];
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
function notify_owner(string $subject, string $html, string $pushBody = '', string $ref = ''): void {
  foreach (owner_emails() as $e) send_mail($e, $subject, $html);
  if (cfg('mock') && !cfg('mock_push')) return;
  try { push_all($subject, $pushBody !== '' ? $pushBody : 'Tap to open the dashboard.', '/admin/' . ($ref !== '' ? '#order=' . rawurlencode($ref) : ''), $ref !== '' ? "o-$ref" : 'dearest'); }
  catch (Throwable $e) { error_log('push failed: ' . $e->getMessage()); }
}
require_once __DIR__ . '/push.php';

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

/* ---------- email ----------
   Sends through the hello@ mailbox over authenticated SMTP (signed, passes SPF/DKIM) when smtp_pass is set,
   otherwise falls back to PHP mail(). Every email has an HTML and a plain-text version. */
$GLOBALS['MAIL_LAST_ERROR'] = '';
function html_to_text(string $html): string {
  $t = preg_replace('/<(style|head)[^>]*>.*?<\/\1>/is', '', $html);
  $t = preg_replace('/<a[^>]+href="([^"]+)"[^>]*>(.*?)<\/a>/is', '$2 ($1)', $t);
  $t = preg_replace('/<br\s*\/?>|<\/(p|div|tr|h1|h2|li|table)>/i', "\n", $t);
  $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
  $t = preg_replace("/[ \t]+/", ' ', $t); $t = preg_replace("/\n\s*\n+/", "\n\n", $t);
  return trim(implode("\n", array_map('trim', explode("\n", $t))));
}
/* $attach: [[file name, path on disk, mime type], ...] */
function build_mime(string $from, string $to, string $subject, string $html, array $attach = []): array {
  $bound = 'dearest_' . bin2hex(random_bytes(8)); $mix = 'dearestmix_' . bin2hex(random_bytes(8));
  $attach = array_values(array_filter($attach, fn($a) => is_file($a[1]) && filesize($a[1]) <= 18 * 1024 * 1024));
  $headers = [
    'Date: ' . date('r'), 'From: Dearest <' . $from . '>', 'To: <' . $to . '>', 'Reply-To: ' . (filter_var($GLOBALS['MAIL_REPLY_TO'] ?? '', FILTER_VALIDATE_EMAIL) ? '<' . $GLOBALS['MAIL_REPLY_TO'] . '>' : 'Dearest <' . $from . '>'),
    'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=', 'Message-ID: <' . bin2hex(random_bytes(12)) . '@fromdearest.tech>',
    'MIME-Version: 1.0', 'Content-Type: multipart/alternative; boundary="' . $bound . '"', 'X-Mailer: Dearest',
  ];
  $body = "--$bound\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode(html_to_text($html)))
        . "--$bound\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$bound--\r\n";
  if ($attach) {   // wrap the message and add the files
    $headers = array_map(fn($h) => str_starts_with($h, 'Content-Type: multipart/alternative') ? 'Content-Type: multipart/mixed; boundary="' . $mix . '"' : $h, $headers);
    $body = "--$mix\r\nContent-Type: multipart/alternative; boundary=\"$bound\"\r\n\r\n" . $body;
    foreach ($attach as [$name, $path, $mime]) {
      $name = preg_replace('/[^\w .-]/', '', $name) ?: 'file';
      $body .= "--$mix\r\nContent-Type: $mime; name=\"$name\"\r\nContent-Disposition: attachment; filename=\"$name\"\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode((string)file_get_contents($path)));
    }
    $body .= "--$mix--\r\n";
  }
  return [$headers, $body];
}
function smtp_send(string $from, string $to, array $headers, string $body): void {
  $host = (string)cfg('smtp_host', 'smtp.hostinger.com'); $port = (int)cfg('smtp_port', 465);
  $user = (string)cfg('smtp_user', $from); $pass = (string)cfg('smtp_pass');
  $fp = @stream_socket_client(($port === 465 && !cfg('smtp_plain_for_tests') ? 'ssl://' : 'tcp://') . "$host:$port", $no, $err, 20);
  if (!$fp) throw new RuntimeException("Could not reach the mail server ($err)");
  stream_set_timeout($fp, 25);
  $read = function () use ($fp) { $d = ''; while (($l = fgets($fp, 1024)) !== false) { $d .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $d; };
  $cmd = function (?string $c, array $ok) use ($fp, $read) {
    if ($c !== null) fwrite($fp, $c . "\r\n");
    $r = $read(); if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException('Mail server said: ' . trim(substr($r, 0, 200)));
    return $r;
  };
  try {
    $cmd(null, [220]); $cmd('EHLO fromdearest.tech', [250]);
    if ($port !== 465 && !cfg('smtp_plain_for_tests')) { $cmd('STARTTLS', [220]); stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT); $cmd('EHLO fromdearest.tech', [250]); }
    $pass = trim($pass); $user = trim($user);
    try { $cmd('AUTH LOGIN', [334]); $cmd(base64_encode($user), [334]); $cmd(base64_encode($pass), [235]); }
    catch (RuntimeException $e) {
      try { $cmd('AUTH PLAIN ' . base64_encode("\0$user\0$pass"), [235]); }
      catch (RuntimeException $e2) { throw new RuntimeException('The mailbox password in secrets.php was not accepted (' . $e2->getMessage() . ')'); }
    }
    $cmd("MAIL FROM:<$from>", [250]); $cmd("RCPT TO:<$to>", [250, 251]); $cmd('DATA', [354]);
    $data = implode("\r\n", $headers) . "\r\n\r\n" . $body;
    $data = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], ["\n", "\r\n"], $data));
    fwrite($fp, $data . "\r\n.\r\n"); $cmd(null, [250]); @fwrite($fp, "QUIT\r\n");
  } finally { fclose($fp); }
}
function send_mail(string $to, string $subject, string $html, array $attach = []): bool {
  $from = (string)cfg('mail_from', 'hello@fromdearest.tech'); $GLOBALS['MAIL_LAST_ERROR'] = '';
  if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { $GLOBALS['MAIL_LAST_ERROR'] = 'invalid address'; return false; }
  [$headers, $body] = build_mime($from, $to, $subject, $html, $attach);
  if ($m = cfg('mock')) { $GLOBALS['MAIL_SENT'] = ($GLOBALS['MAIL_SENT'] ?? 0) + 1; @mkdir("$m/_mail", 0777, true); file_put_contents("$m/_mail/" . sprintf('%.6f', microtime(true)) . '-' . bin2hex(random_bytes(3)) . '.html', "To: $to\nSubject: $subject\n\n$html"); return true; }
  try {
    if (cfg('smtp_pass')) { smtp_send($from, $to, $headers, $body); mail_log($to, $subject, 'ok'); $GLOBALS['MAIL_SENT'] = ($GLOBALS['MAIL_SENT'] ?? 0) + 1; return true; }
    $extra = implode("\r\n", array_filter($headers, fn($h) => !preg_match('/^(To|Subject):/', $h)));
    if (!@mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $extra, '-f' . $from)) throw new RuntimeException('PHP mail() refused the message');
    mail_log($to, $subject, 'ok (php mail)'); $GLOBALS['MAIL_SENT'] = ($GLOBALS['MAIL_SENT'] ?? 0) + 1; return true;
  } catch (Throwable $e) { $GLOBALS['MAIL_LAST_ERROR'] = $e->getMessage(); error_log("mail to $to failed: " . $e->getMessage()); mail_log($to, $subject, 'FAILED: ' . $e->getMessage()); return false; }
}
/* private send log (last 200 lines), so failed emails can be traced */
function mail_log(string $to, string $subject, string $result): void {
  $f = priv_dir() . '/mail.log'; $lines = is_file($f) ? file($f, FILE_IGNORE_NEW_LINES) : [];
  $lines[] = date('d M H:i:s') . ' | ' . $to . ' | ' . mb_substr($subject, 0, 70) . ' | ' . mb_substr(preg_replace('/\s+/', ' ', $result), 0, 200);
  @file_put_contents($f, implode("\n", array_slice($lines, -200)) . "\n", LOCK_EX); @chmod($f, 0600);
}
function mask_email(string $e): string { return preg_replace('/^(.{2}).*(@.*)$/', '$1***$2', $e); }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Email template. $opt: pre (inbox preview text), kicker, hero (assets/email/<name>.png), steps (1-3), card (label => value rows),
   quote (customer text), after (html under the button), owner (simpler footer for owner alerts) */
function mail_layout(string $title, string $body, string $btnText = '', string $btnUrl = '', array $opt = []): string {
  $W = '#5b1230'; $R = '#a3174a'; $INK = '#2a0d18'; $MUTE = '#6b4a55'; $LINE = '#f0d9cc'; $PAPER = '#fff0e6';
  $F = "font-family:'Helvetica Neue',Helvetica,Arial,sans-serif"; $SERIF = "font-family:Georgia,'Times New Roman',serif";
  $img = fn($n) => SITE . '/assets/email/' . $n . '.png';
  $pre = h($opt['pre'] ?? strip_tags($body));
  $hero = !empty($opt['hero']) ? '<tr><td align="center" style="padding:30px 30px 0"><img src="' . $img($opt['hero']) . '" width="150" alt="" style="display:block;width:150px;max-width:60%;height:auto;border:0"></td></tr>' : '';
  $kicker = !empty($opt['kicker']) ? '<p style="margin:0 0 10px;' . $F . ';font-size:12px;letter-spacing:2px;text-transform:uppercase;font-weight:700;color:' . $R . '">' . h($opt['kicker']) . '</p>' : '';
  $steps = '';
  if (!empty($opt['steps'])) {
    $labels = ['Order received', 'Being made', 'Delivered']; $cells = '';
    foreach ($labels as $i => $l) {
      $on = $i < $opt['steps']; $cur = $i === $opt['steps'] - 1;
      $dot = $on ? "background:$W;color:#ffffff;border:2px solid $W" : "background:#ffffff;color:$MUTE;border:2px solid $LINE";
      $cells .= '<td width="33%" align="center" valign="top" style="padding:0 4px"><div style="width:30px;height:30px;line-height:30px;border-radius:50%;' . $dot . ';' . $F . ';font-size:14px;font-weight:700;margin:0 auto">' . ($on && !$cur ? '✓' : ($i + 1)) . '</div>'
        . '<p style="margin:8px 0 0;' . $F . ';font-size:12.5px;line-height:1.3;color:' . ($on ? $INK : $MUTE) . ';font-weight:' . ($cur ? '700' : '400') . '">' . $l . '</p></td>';
    }
    $steps = '<tr><td style="padding:22px 30px 4px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $PAPER . ';border-radius:16px"><tr><td style="padding:16px 8px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>' . $cells . '</tr></table></td></tr></table></td></tr>';
  }
  $card = '';
  if (!empty($opt['card'])) {
    $rows = ''; $n = 0;
    foreach ($opt['card'] as $k => $v) {
      $rows .= '<tr><td valign="top" style="padding:11px 16px;' . ($n++ ? "border-top:1px solid $LINE;" : '') . $F . ';font-size:14px;color:' . $MUTE . ';width:38%">' . h($k) . '</td>'
        . '<td valign="top" style="padding:11px 16px;' . ($n > 1 ? "border-top:1px solid $LINE;" : '') . $F . ';font-size:14px;color:' . $INK . ';font-weight:600;word-break:break-word">' . $v . '</td></tr>';
    }
    $card = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 4px;border:1px solid ' . $LINE . ';border-radius:16px;border-collapse:separate;background:#ffffff">' . $rows . '</table>';
  }
  $quote = !empty($opt['quote']) ? '<div style="margin:18px 0 4px;padding:16px 18px;background:' . $PAPER . ';border-left:4px solid ' . $R . ';border-radius:12px;' . $F . ';font-size:15px;line-height:1.6;color:' . $INK . ';white-space:pre-wrap">' . h($opt['quote']) . '</div>' : '';
  $btn = $btnUrl ? '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:26px auto 6px"><tr><td align="center" bgcolor="' . $W . '" style="border-radius:99px;background:' . $W . '">'
    . '<a href="' . h($btnUrl) . '" style="display:inline-block;padding:15px 32px;' . $F . ';font-size:16px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:99px">' . h($btnText) . ' &rarr;</a></td></tr></table>' : '';
  $after = $opt['after'] ?? '';
  $foot = !empty($opt['owner'])
    ? 'Dearest owner alert · <a href="' . SITE . '/admin/" style="color:' . $R . '">Open dashboard</a>'
    : 'Questions? Just reply to this email, we read every one.<br><a href="' . SITE . '/terms/" style="color:' . $MUTE . '">Terms</a> &nbsp;·&nbsp; <a href="' . SITE . '/privacy/" style="color:' . $MUTE . '">Privacy</a> &nbsp;·&nbsp; <a href="' . SITE . '/refunds/" style="color:' . $MUTE . '">Refunds</a><br>Dearest · Visakhapatnam, India';
  return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light"><title>' . h($title) . '</title></head>'
    . '<body style="margin:0;padding:0;background:' . $PAPER . ';-webkit-text-size-adjust:100%">'
    . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">' . mb_substr($pre, 0, 140) . str_repeat('&#8204;&nbsp;', 40) . '</div>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $PAPER . '"><tr><td align="center" style="padding:28px 14px 36px">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px">'
    . '<tr><td align="center" style="padding:0 0 18px"><a href="' . SITE . '" style="text-decoration:none"><img src="' . $img('logo') . '" width="38" alt="" style="vertical-align:middle;border:0;width:38px;height:auto"><span style="' . $SERIF . ';font-size:26px;color:' . $W . ';vertical-align:middle;padding-left:8px">Dearest</span></a>'
    . '<p style="margin:4px 0 0;' . $F . ';font-size:12px;letter-spacing:1px;color:' . $MUTE . '">Feelings, powered by motion.</p></td></tr>'
    . '<tr><td style="background:#fffdfb;border:1px solid ' . $LINE . ';border-radius:26px;overflow:hidden">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="height:6px;border-radius:26px 26px 0 0;background:' . $W . ';background-image:linear-gradient(90deg,' . $W . ',' . $R . ',#f9c6d3);font-size:0;line-height:0">&nbsp;</td></tr>'
    . $hero . $steps
    . '<tr><td style="padding:' . ($hero || $steps ? '24px' : '32px') . ' 30px 34px;' . $F . ';font-size:16px;line-height:1.65;color:' . $INK . '">'
    . $kicker . '<h1 style="margin:0 0 14px;' . $SERIF . ';font-weight:normal;font-size:28px;line-height:1.25;color:' . $W . '">' . h($title) . '</h1>'
    . $body . $quote . $card . $btn . $after . '</td></tr></table></td></tr>'
    . '<tr><td align="center" style="padding:22px 20px 0;' . $F . ';font-size:12.5px;line-height:1.7;color:' . $MUTE . '">' . $foot . '</td></tr>'
    . '</table></td></tr></table></body></html>';
}
function revise_url(array $o): string { return SITE . '/revise/?o=' . rawurlencode($o['ref']) . '&t=' . rawurlencode($o['token']); }
/* ---------- photos & song sent after ordering ---------- */
const MEDIA_DAYS = 7;   // photos and the song can be added up to 7 days after delivery (separate from the 2-hour change window)
function add_media_url(array $o): string { return SITE . '/add/?o=' . rawurlencode($o['ref']) . '&t=' . rawurlencode($o['token']); }
function media_received(array $o): bool { foreach ($o['revisions'] ?? [] as $r) if (($r['kind'] ?? '') === 'media') return true; return !empty($o['media_added']); }
/* no photos or song yet: the page is built with illustrations, and every email offers the "add your photos & song" button */
function media_pending(array $o): bool {
  if (media_received($o)) return false;
  if (in_array($o['wedding']['look'] ?? '', ['illustration', 'motifs'], true)) return false;   // they chose artwork instead of photos
  return !empty($o['media_later']) || (empty($o['files']) && empty($o['music']));
}
function media_open(array $o): bool { return empty($o['delivered_at']) || time() <= (int)$o['delivered_at'] + MEDIA_DAYS * 86400; }
/* wedding invites come with an MP4 video invite, built next to the page (codewish/<slug>/invite.mp4) */
function video_path(array $o): string { return dirname(__DIR__) . '/' . $o['slug'] . '/' . basename((string)($o['video'] ?? 'invite.mp4')); }
function video_url(array $o): string { return SITE . '/' . $o['slug'] . '/' . rawurlencode(basename((string)($o['video'] ?? 'invite.mp4'))); }
function video_attach(array $o): array {
  if (empty($o['video']) || !is_file(video_path($o))) return [];
  $nm = 'Wedding invite ' . preg_replace('/[^\w &-]/u', '', implode(' and ', array_filter((array)($o['wedding']['names'] ?? []))) ?: $o['recipient']) . '.mp4';
  return [[$nm, video_path($o), 'video/mp4']];
}
function video_box(array $o, string $lead): string {
  if (empty($o['video'])) return '';
  return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 0;border-radius:16px;background:#5b1230"><tr><td style="padding:18px 20px;font-family:Helvetica,Arial,sans-serif;font-size:14.5px;line-height:1.6;color:#ffffff">'
    . '<b style="font-size:16px">🎬 Your video invite</b><br>' . $lead
    . '<p style="margin:14px 0 0;text-align:center"><a href="' . h(video_url($o)) . '" style="display:inline-block;background:#f9c6d3;color:#3a0a1d;font-weight:700;text-decoration:none;padding:12px 24px;border-radius:99px">Download the video</a></p></td></tr></table>';
}
function media_box(array $o, string $lead): string {
  return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 0;border-radius:16px;background:#fff0e6;border:2px dashed #c8365f"><tr><td style="padding:18px 20px;font-family:Helvetica,Arial,sans-serif;font-size:14.5px;line-height:1.6;color:#2a0d18">'
    . '<b style="font-size:16px;color:#a3174a">📸 Make it truly theirs: add your photos &amp; song</b><br>' . $lead
    . '<p style="margin:14px 0 0;text-align:center"><a href="' . h(add_media_url($o)) . '" style="display:inline-block;background:#c8365f;color:#ffffff;font-weight:700;text-decoration:none;padding:12px 24px;border-radius:99px">Add photos &amp; song</a></p>'
    . '<p style="margin:10px 0 0;font-size:12.5px;color:#6b4a55;text-align:center">This doesn\'t use any of your free changes. You can add them up to ' . MEDIA_DAYS . ' days after delivery.</p></td></tr></table>';
}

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
/* countdown pages: the customer's own link to see every day early (never shown to the recipient) */
function countdown_key(array $o): string { return substr(hash('sha256', ($o['token'] ?? '') . '|countdown'), 0, 10); }
function countdown_preview_url(array $o): string { return page_url($o) . '?preview=' . countdown_key($o); }
function countdown_line(array $o): string { $c = $o['countdown'] ?? null; if (!$c) return '';
  return (int)$c['days'] . ' days · Day 1 opens ' . date('D j M', strtotime($c['start'])) . ' · the big day ' . date('D j M', strtotime($c['end'])); }
function public_brief(array $o): array {
  $keep = ['ref','created','manual','name','occasion','occasion_other','recipient','needed_by','vibe','sections','section_notes','story','slug','files','music','music_plan','wedding','inspiration','amount','revisions','media_later','ai_draft','ai_design'];
  $b = array_intersect_key($o, array_flip($keep));
  $b['url'] = SITE . '/' . $o['slug'] . '/';
  if (media_pending($o)) $b['photos_coming_later'] = true;
   // builder: use illustrations, photos & song arrive later as a 'media' revision
  if (!empty($o['pin']['code'])) $b['pin_lock'] = ['pin' => $o['pin']['code'], 'hint' => $o['pin']['hint'] ?? '', 'how' => 'run toolkit/pinlock.mjs as the last step; keep the unlocked copy in orders/<ref>/unlocked.html'];
  if (!empty($o['countdown'])) $b['countdown'] = $o['countdown'] + ['preview_key' => countdown_key($o), 'unlock' => 'each day at 00:00 India time (Asia/Kolkata, UTC+05:30)'];
  $b['revisions'] = array_map(fn($r) => array_intersect_key($r, array_flip(['n','text','created','paid','kind','files','music'])),
    array_values(array_filter($o['revisions'] ?? [], fn($r) => in_array($r['status'] ?? '', ['requested','synced','done','emailed'], true))));
  return $b;
}

/* ---------- after a successful payment (called by verify.php and webhook.php; safe to call twice) ---------- */
function mark_paid(string $ref, string $rzpOrderId, string $paymentId): array {
  return with_lock($ref, function () use ($ref, $rzpOrderId, $paymentId) {
    $o = load_order($ref); if (!$o) throw new RuntimeException('Order not found');
    if (($o['rzp_order_id'] ?? '') === $rzpOrderId) {
      if ($o['status'] === 'created') {
        if (!empty($o['ai_design'])) { try { if (!defined('DZ_LIB_ONLY')) define('DZ_LIB_ONLY', true); require_once __DIR__ . '/design.php'; design_stats('paid'); } catch (Throwable $e) { error_log('dz paid: ' . $e->getMessage()); } }
        $o['status'] = 'paid'; $o['paid_at'] = time(); $o['payment_id'] = $paymentId; $o['mail_pending'] = array_merge(['received', 'owner_new'], !empty($o['cupid']) && empty($o['cupid']['self']) ? ['cupid_used'] : []); save_order($o);
        after_response(fn() => send_pending_mails($ref));   // emails go out after the customer's browser has its answer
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
  $left = max(0, FREE_REVISIONS - count(array_filter($o['revisions'], fn($x) => empty($x['paid']) && ($x['status'] ?? '') !== 'awaiting_payment' && ($x['kind'] ?? '') !== 'media')));
  send_mail($o['email'], "Got it! We're updating " . $o['recipient'] . "'s page", mail_layout("We're on it, " . first_name($o['name']), 
    '<p style="margin:0 0 6px">We received your change request for <b>' . h($o['recipient']) . '\'s</b> page. You\'ll get an email the moment the update is live.</p>',
    '', '', ['kicker' => 'Change #' . $r['n'] . ' received', 'hero' => 'sparkle', 'pre' => 'Your change request is in. We will email you when it is live.', 'quote' => $r['text'],
      'card' => ['Page' => '<a href="' . h(page_url($o)) . '" style="color:#a3174a">' . h(str_replace('https://', '', page_url($o))) . '</a>',
                 'This change' => !empty($r['paid']) ? 'Paid · ₹' . REVISION_PRICE : 'Free',
                 'Free changes left' => $left . ' of ' . FREE_REVISIONS]]));
  notify_owner("✏️ Change #{$r['n']} requested: {$o['recipient']} ({$o['ref']})" . (!empty($r['paid']) ? ' · paid ₹' . REVISION_PRICE : ' · free'), mail_layout('Change requested',
    '<p style="margin:0">' . h($o['name']) . ' asked for a change to ' . h($o['recipient']) . '\'s page.</p>', 'Open dashboard', SITE . '/admin/',
    ['owner' => true, 'kicker' => 'Owner alert', 'quote' => $r['text'], 'card' => ['Order' => h($o['ref']), 'Page' => h(page_url($o)), 'Customer' => h($o['name']) . '<br>' . h($o['email'])]]),
    mb_substr($o['name'] . ': ' . $r['text'], 0, 140), $o['ref']);
}
function page_url(array $o): string { return SITE . '/' . $o['slug'] . '/'; }
function first_name(string $n): string { $f = trim(explode(' ', trim($n))[0] ?? ''); return $f !== '' ? $f : 'there'; }
/* Work to do after the reply has been sent, so slow email never holds up (or gets cut off with) the checkout request. */
function after_response(callable $fn): void {
  static $q = null;
  if ($q === null) { $q = []; register_shutdown_function(function () use (&$q) {
    ignore_user_abort(true); @set_time_limit(120);
    if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    foreach ($q as $f) { try { $f(); } catch (Throwable $e) { error_log('after_response: ' . $e->getMessage()); } }
  }); }
  $q[] = $fn;
}
/* Sends the order emails still owed; each is ticked off only once it has gone. Cron retries anything left. */
function send_pending_mails(string $ref): void {
  with_lock($ref, function () use ($ref) {
    $o = load_order($ref); if (!$o || empty($o['mail_pending'])) return;
    foreach ($o['mail_pending'] as $k) {
      $GLOBALS['MAIL_OK'] = 0;
      if ($k === 'received') { if (send_mail_ok(fn() => mail_order_received($o))) $o['emails']['received'] = time(); else continue; try { wa_received($o); } catch (Throwable $e) { error_log('wa received: ' . $e->getMessage()); } }
      if ($k === 'owner_new') { if (send_mail_ok(fn() => mail_owner_new_order($o))) $o['emails']['owner_new'] = time(); else continue; }
      if ($k === 'cupid_used') { if (mail_cupid_used($o)) $o['emails']['cupid_used'] = time(); else continue; }
      $o['mail_pending'] = array_values(array_diff($o['mail_pending'], [$k])); save_order($o);
    }
  });
}
/* true if at least one email inside $fn was accepted by the mail server */
function send_mail_ok(callable $fn): bool { $before = $GLOBALS['MAIL_SENT'] ?? 0; $fn(); return ($GLOBALS['MAIL_SENT'] ?? 0) > $before; }
function mail_order_received(array $o): void {
  $url = page_url($o); $n = count($o['sections']);
  if (!empty($o['manual'])) {   // wedding invites: designed by the team, by hand, with the couple
    send_mail($o['email'], 'Your wedding invite with Dearest 💍', mail_layout('Thank you, ' . first_name($o['name']) . '!',
      '<p style="margin:0 0 10px">Your payment is confirmed and a beautiful website is in progress for <b>' . h($o['recipient']) . '</b>. Our design team is creating it by hand, following the details, style and references you shared.</p>'
      . '<p style="margin:0">We will email you <b>within 4 hours</b> to go over the design. Nothing is sent to your guests until you\'re happy with it.</p>',
      '', '', ['kicker' => 'Order confirmed', 'hero' => 'envelope', 'steps' => 2, 'pre' => 'Payment confirmed. Your wedding website is in progress, and we will reach out within 4 hours.',
        'card' => ['Order' => h($o['ref']), 'Couple' => h($o['recipient']), 'Paid' => '₹' . (int)$o['amount']]]));
    return;
  }
  send_mail($o['email'], "We're making something special for " . $o['recipient'] . ' 💌', mail_layout("Thank you, " . first_name($o['name']) . '!',
    '<p style="margin:0 0 10px">Your payment is confirmed and we have started on <b>' . h($o['recipient']) . '\'s</b> page. We read every word of your story, and it shows.</p>'
    . '<p style="margin:0">You\'ll get another email with the link as soon as it\'s ready: <b>within 4 hours</b>, usually much sooner.</p>'
    . (!empty($o['pin']['code']) ? '<p style="margin:10px 0 0">🔒 <b>PIN lock:</b> the page will open with the PIN you chose (<b>' . h($o['pin']['code']) . '</b>).</p>' : '')
    . (!empty($o['countdown']) ? '<p style="margin:10px 0 0">🎁 <b>Countdown:</b> ' . h(countdown_line($o)) . '. A new surprise unlocks every day at midnight on the same link.</p>' : ''),
    '', '', ['kicker' => 'Order confirmed', 'hero' => 'envelope', 'steps' => 2, 'pre' => 'Payment confirmed. Your page for ' . $o['recipient'] . ' is being made.',
      'card' => ['Order' => h($o['ref']), 'For' => h($o['recipient']) . ' · ' . h($o['occasion']), 'Page address' => h(str_replace('https://', '', $url)),
                 'Sections' => h(implode(', ', $o['sections'])), 'Needed by' => h(date('j M Y', strtotime($o['needed_by']))), 'Paid' => '₹' . (int)$o['amount']],
      'after' => (media_pending($o) ? media_box($o, 'No photos or song yet? No problem. We\'ll make your page with beautiful illustrations, and the moment you add your photos and song we swap them in.') : '') . '<p style="margin:22px 0 0;font-size:14px;color:#6b4a55">After delivery you get <b>' . FREE_REVISIONS . ' free rounds of changes</b>. Extra rounds are ₹' . REVISION_PRICE . ' each.</p>']));
}
function mail_owner_new_order(array $o): void {
  $src = trim(($o['ref_source'] ?? '') . (($o['ref_detail'] ?? '') !== '' ? ' · ' . $o['ref_detail'] : ''));
  notify_owner("💰 New order ₹{$o['amount']}: {$o['recipient']} ({$o['ref']})", mail_layout('New paid order · ₹' . (int)$o['amount'],
    '<p style="margin:0">' . h($o['name']) . ' ordered a ' . h($o['occasion']) . ' page for ' . h($o['recipient']) . '. ' . (!empty($o['manual']) ? '<b>Wedding invite: made by hand.</b> The scheduled builder will not touch it and nothing is emailed until the team tells Claude what to build.' : 'It goes to the builder automatically.') . '</p>', 'Open dashboard', SITE . '/admin/',
    ['owner' => true, 'kicker' => 'Owner alert', 'quote' => mb_substr($o['story'], 0, 600) . (mb_strlen($o['story']) > 600 ? '…' : ''),
     'card' => ['Order' => h($o['ref']), 'Customer' => h($o['name']) . '<br>' . h($o['email']) . '<br>' . h($o['phone']), 'Page' => h(page_url($o))] + (!empty($o['cupid']) ? ['Circle code' => h($o['cupid']['code']) . (!empty($o['cupid']['self']) ? ' (own code, no reward)' : ' · reward ₹' . cupid_commission($o) . ' after delivery')] : []) + [
                'Sections' => h(implode(', ', $o['sections'])), 'Uploads' => count($o['files'] ?? []) . ' photos' . (!empty($o['music']) ? ' · 1 song' : ''),
                'Wedding' => !empty($o['wedding']) ? implode('<br>', array_map(fn($e) => h($e['name'] . ' · ' . date('j M', strtotime($e['date'])) . ($e['time'] ? ' ' . $e['time'] : '') . ' · ' . $e['venue']), $o['wedding']['events'])) . (!empty($o['wedding']['video']) ? '<br>🎬 + MP4 video invite (₹' . VIDEO_ADDON . ')' : '') . '<br>Look: ' . h($o['wedding']['look'] ?? 'photos') : '—',
                'Song plays' => !empty($o['music_plan']['when']) ? h($o['music_plan']['when'] . ($o['music_plan']['after'] ? ': ' . $o['music_plan']['after'] : '') . ($o['music_plan']['note'] ? ' (' . $o['music_plan']['note'] . ')' : '')) : '—',
                'Needed by' => h($o['needed_by']) . (!empty($o['pin']['code']) ? '<br>🔒 PIN lock: ' . h($o['pin']['code']) : '') . (!empty($o['countdown']) ? '<br>🎁 Countdown: ' . h(countdown_line($o)) . ' (+₹' . (int)$o['countdown']['price'] . ')' : ''), 'Came from' => h($src ?: 'Not given'),
                'Inspiration' => ($o['inspiration']['links'] ?? []) || !empty($o['inspiration']['screenshot']) ? implode('<br>', array_map('h', $o['inspiration']['links'] ?? [])) . (!empty($o['inspiration']['references']) ? '<br>+ ' . count($o['inspiration']['references']) . ' design reference file(s)' : '') . (!empty($o['inspiration']['screenshot']) ? '<br>+ screenshot' : '') . (($o['inspiration']['note'] ?? '') !== '' ? '<br><i>' . h($o['inspiration']['note']) . '</i>' : '') : 'None']]),
    "{$o['name']} · {$o['occasion']} for {$o['recipient']} · " . count($o['sections']) . ' sections. Building now.', $o['ref']);
}
function mail_ready(array $o): void {
  $url = page_url($o); $go = open_url($o);   // the button and link record the first open
  send_mail($o['email'], $o['recipient'] . "'s page is ready 💌", mail_layout('It\'s ready, ' . first_name($o['name']) . '!',
    '<p style="margin:0 0 6px">The page for <b>' . h($o['recipient']) . '</b> is live. Open it on your phone first, then send it when the moment is right.</p>'
    . (!empty($o['pin']['code']) ? '<p style="margin:12px 0 0;padding:12px 14px;background:#fff0e6;border-radius:12px;color:#2a0d18"><b>🔒 Your page is locked with PIN ' . h($o['pin']['code']) . '</b>' . (!empty($o['pin']['hint']) ? ' (hint shown: ' . h($o['pin']['hint']) . ')' : '') . '. Send them the link, and tell them the PIN separately or let the hint do the work. Once opened on a phone, it remembers the PIN.</p>' : '')
    . (!empty($o['countdown']) ? '<p style="margin:12px 0 0;padding:12px 14px;background:#fff0e6;border-radius:12px;color:#2a0d18"><b>🎁 Your countdown:</b> ' . h(countdown_line($o)) . '. Send them the link once; a new surprise unlocks on it every day at midnight (India time).<br><b>Want to check every day now?</b> Use your private preview link (don\'t share it): <a href="' . h(countdown_preview_url($o)) . '" style="color:#a3174a;font-weight:700">preview all days</a></p>' : '')
    . video_box($o, 'Your invite also comes as a short video, attached to this email. Send it on WhatsApp along with the link, so guests can watch it right in the chat.')
    . (media_pending($o) ? media_box($o, 'Here\'s the first draft of the page, made with illustrations in place of photos. Add your photos and song with the button below and we will swap them in for you, usually within a few hours.') : '')
    . '<p style="margin:12px 0 0;padding:10px 14px;background:#fde4e4;border-radius:12px;color:#8a1230;font-size:14.5px"><b>⏰ Important:</b> changes and refund requests are possible for <b>2 hours from the moment you first open your page</b> using the button below. After that the page is locked.</p>'
    . '<p style="margin:14px 0 0;text-align:center;font-size:17px"><a href="' . h($go) . '" style="color:#a3174a;font-weight:700;text-decoration:none">' . h(str_replace('https://', '', $url)) . '</a></p>',
    'Open the page', $go,
    ['kicker' => 'Delivered', 'hero' => 'gift', 'steps' => 3, 'pre' => 'Your Dearest page for ' . $o['recipient'] . ' is live. Tap to open it.',
     'after' => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:26px 0 0;background:#fff0e6;border-radius:16px"><tr><td style="padding:18px 20px;font-family:Helvetica,Arial,sans-serif;font-size:14.5px;line-height:1.7;color:#2a0d18">'
       . '<b style="font-size:15px">Tips for the big moment</b><br>💬 Share the link on WhatsApp or Instagram, or print it as a QR code on a card.<br>📶 Motion sections (wave, smile, clap, run) ask them to turn off the internet first. That\'s part of the magic.<br>🔒 Only people with the link can open it, and it is hidden from Google.</td></tr></table>'
       . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 0;border:2px solid #a3174a;border-radius:16px;background:#ffffff"><tr><td style="padding:18px 20px;font-family:Helvetica,Arial,sans-serif;font-size:14.5px;line-height:1.65;color:#2a0d18">'
       . '<p style="margin:0 0 12px;padding:12px 14px;background:#fff0e6;border-radius:12px;color:#2a0d18"><b>💬 Anything you\'d like better?</b> Tell us what to improve and we\'ll fix it: the <b>illustrations</b>, <b>theme and colours</b>, <b>animations</b>, <b>photos</b>, <b>wording</b>, <b>music</b>, or anything else. Just press <b>Ask for a change</b> below and describe it in your own words.</p>'
         . '<b style="font-size:16px;color:#a3174a">⏰ Please check your page within 2 hours</b><br>'
       . 'Your 2-hour window starts <b>the first time you open your page</b> from this email. For those 2 hours you can ask for changes (' . FREE_REVISIONS . ' free rounds) or raise a refund request. '
       . '<b>After that, your page is locked:</b> changes can no longer be requested from the link and no refund can be claimed. Need something changed later? Just email us at <a href="mailto:hello@fromdearest.tech" style="color:#a3174a">hello@fromdearest.tech</a> and we will see what we can do.'
       . '<br><span style="color:#6b4a55;font-size:13.5px">If you don\'t open it within 24 hours, the 2 hours start automatically (until ' . h(ist_time((int)$o['delivered_at'] + CHANGE_AUTOSTART + CHANGE_WINDOW)) . ' IST at the latest).</span>'
       . '<p style="margin:14px 0 0;text-align:center"><a href="' . h(revise_url($o)) . '" style="display:inline-block;background:#5b1230;color:#ffffff;font-weight:700;text-decoration:none;padding:11px 22px;border-radius:99px">Ask for a change</a></p></td></tr></table>']), video_attach($o));
}
function mail_owner_delivered(array $o): void {
  notify_owner("✅ Delivered: {$o['recipient']} ({$o['ref']})", mail_layout('Page delivered', '<p style="margin:0">' . h($o['recipient']) . '\'s page is live and ' . h($o['name']) . ' has been emailed the link.</p>', 'Open the page', page_url($o),
    ['owner' => true, 'kicker' => 'Owner alert', 'card' => ['Order' => h($o['ref']), 'Customer' => h($o['name']) . '<br>' . h($o['email']), 'Page' => h(page_url($o))] + (!empty($o['video']) ? ['Video invite' => '<a href="' . h(video_url($o)) . '">' . h(basename($o['video'])) . '</a> · attached for the customer'] : [])]),
    "Live at fromdearest.tech/{$o['slug']} · {$o['name']} has the link.", $o['ref']);
}
function mail_revision_live(array $o, array $r): void {
  if (($r['kind'] ?? '') === 'media') {   // photos & song swapped in: its own happy email
    send_mail($o['email'], 'Your photos are on ' . $o['recipient'] . "'s page 📸", mail_layout('Your photos are in!',
      '<p style="margin:0">We\'ve added your ' . (!empty($r['files']) ? 'photos' : '') . (!empty($r['files']) && !empty($r['music']) ? ' and ' : '') . (!empty($r['music']) ? 'song' : '')
      . ' to <b>' . h($o['recipient']) . '\'s</b> page. Open it to see the real thing.</p>', 'See the page', open_url($o),
      ['kicker' => 'Photos added', 'hero' => 'confetti', 'pre' => 'Your photos and song are now on the page.',
       'after' => '<p style="margin:20px 0 0;font-size:14px;color:#6b4a55;text-align:center">This didn\'t use any of your free changes. Want to add more? <a href="' . h(add_media_url($o)) . '" style="color:#a3174a">Add more photos</a></p>']));
    return;
  }
  $left = max(0, FREE_REVISIONS - count(array_filter($o['revisions'], fn($x) => empty($x['paid']) && ($x['status'] ?? '') !== 'awaiting_payment' && ($x['kind'] ?? '') !== 'media')));
  send_mail($o['email'], 'Your changes are live ✨', mail_layout('Updated!',
    '<p style="margin:0">Change #' . (int)$r['n'] . ' is now live on <b>' . h($o['recipient']) . '\'s</b> page. Refresh the page to see it.</p>' . (!empty($o['video']) ? '<p style="margin:10px 0 0">🎬 Your video invite has been updated too. The new one is attached, or <a href="' . h(video_url($o)) . '" style="color:#a3174a;font-weight:700">download it here</a>.</p>' : ''),
    'See the update', open_url($o),
    ['kicker' => 'Change #' . $r['n'] . ' done', 'hero' => 'confetti', 'pre' => 'Your change is live. Refresh the page to see it.', 'quote' => $r['text'],
     'after' => changes_open($o)
       ? '<p style="margin:20px 0 0;font-size:14.5px;color:#6b4a55;text-align:center">' . ($left ? "You have <b>$left free change" . ($left > 1 ? 's' : '') . '</b> left.' : 'Further changes are ₹' . REVISION_PRICE . ' each.')
         . '<br>⏰ ' . (change_deadline($o) ? 'Changes are possible until <b>' . h(ist_time(change_deadline($o))) . '</b>.' : 'Your 2-hour window starts when you first open your page.') . ' After that your page is locked (no refunds; for later edits, email hello@fromdearest.tech).'
         . '<br><a href="' . h(revise_url($o)) . '" style="color:#a3174a;font-weight:700">Ask for another change</a></p>'
       : '<p style="margin:20px 0 0;font-size:14.5px;color:#6b4a55;text-align:center">The 2-hour window for changes has closed, so your page is now locked. Need something changed later? Email <a href="mailto:hello@fromdearest.tech" style="color:#a3174a">hello@fromdearest.tech</a> and we will see what we can do. 💌</p>'])
     , video_attach($o));
  notify_owner("✅ Change #{$r['n']} live: {$o['recipient']} ({$o['ref']})", mail_layout('Change delivered', '<p style="margin:0">Change #' . (int)$r['n'] . ' is live and ' . h($o['name']) . ' has been emailed.</p>', 'Open the page', page_url($o),
    ['owner' => true, 'kicker' => 'Owner alert', 'quote' => $r['text']]),
    "Change #{$r['n']} is live and {$o['name']} has been emailed.", $o['ref']);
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
  elseif (in_array($st, ['paid','synced'], true)) { $g = !empty($o['needs_help']) ? 'failed' : 'progress'; $label = $g === 'failed' ? 'Needs attention' : ($st === 'paid' ? 'Paid, queued' : (!empty($o['building_at']) ? 'Being built' : 'Received, waiting for builder')); }
  else { $g = 'delivered'; $label = $revPending ? 'Revision in progress' : 'Delivered'; }
  $paid = !empty($o['paid_at']);
  $revenue = empty($o['refunded']) && $paid ? (int)$o['amount'] + $paidRevs * REVISION_PRICE : 0;
  $late = in_array($g, ['progress','failed'], true) && (($o['needed_by'] ?? '9999') < date('Y-m-d') || (int)($o['paid_at'] ?? time()) < time() - 4 * 3600);
  return ['ref'=>$o['ref'],'created'=>$o['created'],'paid_at'=>$o['paid_at'] ?? null,'delivered_at'=>$o['delivered_at'] ?? null,'first_opened'=>$o['first_opened'] ?? null,
    'group'=>$g,'label'=>$label,'late'=>$late,'needs_help'=>$o['needs_help'] ?? null,'refunded'=>!empty($o['refunded']),
    'name'=>$o['name'],'email'=>$o['email'],'phone'=>$o['phone'],'occasion'=>$o['occasion'],'occasion_other'=>$o['occasion_other'] ?? '',
    'recipient'=>$o['recipient'],'needed_by'=>$o['needed_by'],'vibe'=>$o['vibe'] ?? '','sections'=>$o['sections'],'story'=>$o['story'],
    'photos'=>count($o['files'] ?? []),'wedding'=>$o['wedding'] ?? null,'music_plan'=>$o['music_plan'] ?? null,'inspiration'=>['links'=>$o['inspiration']['links'] ?? [],'note'=>$o['inspiration']['note'] ?? '','screenshot'=>!empty($o['inspiration']['screenshot'])],'music'=>!empty($o['music']),'slug'=>$o['slug'],'url'=>SITE . '/' . $o['slug'] . '/',
    'amount'=>(int)$o['amount'],'revenue'=>$revenue,'payment_id'=>$o['payment_id'] ?? null,
    'ref_source'=>$o['ref_source'] ?? '','ref_detail'=>$o['ref_detail'] ?? '','landing'=>$o['landing'] ?? '',
    'revisions'=>array_map(fn($r) => ['n'=>$r['n'],'text'=>$r['text'],'created'=>$r['created'],'paid'=>!empty($r['paid']),'status'=>$r['status']], $revs),
    'revise_url'=>$paid ? revise_url($o) : null];
}
require_once __DIR__ . '/cupid.php';


/* ---------- WhatsApp (Meta Cloud API) ----------
   Sends the page link on WhatsApp next to the email, only to customers who ticked "send it on WhatsApp too".
   Needs in private/secrets.php (entered by the owner): 'wa_token' (permanent access token), 'wa_phone_id'
   (the WhatsApp phone number ID), and approved UTILITY templates named by 'wa_tpl_ready' (default dearest_page_ready)
   and 'wa_tpl_change' (default dearest_change_ready), language 'wa_lang' (default en). Each template's body has
   {{1}} customer's first name, {{2}} recipient's name, {{3}} the page link. Off until both keys are set.
   Every send is logged (no token, last 4 digits of the number only) in private/wa.log. */
/* WhatsApp is paused until testing is complete: nothing is sent or answered unless 'wa_live' => true is in secrets. */
function wa_enabled(): bool { return !empty(cfg('wa_live', false)) && (string)cfg('wa_token', '') !== '' && (string)cfg('wa_phone_id', '') !== ''; }
function wa_number(string $phone): string {
  $d = preg_replace('/\D/', '', $phone);
  if (strlen($d) === 11 && $d[0] === '0') $d = substr($d, 1);
  if (strlen($d) === 10) $d = '91' . $d;          // Indian numbers typed without the country code
  return (strlen($d) >= 11 && strlen($d) <= 15) ? $d : '';
}
function wa_log(string $line): void { @file_put_contents(priv_dir() . '/wa.log', date('c') . ' ' . $line . "\n", FILE_APPEND | LOCK_EX); }
/* returns ['ok'=>bool, 'id'|'error'=>string] */
function wa_template(string $phone, string $tpl, array $params, string $ref = '', string $lang = ''): array {
  if (!wa_enabled()) return ['ok' => false, 'error' => 'WhatsApp not set up'];
  $to = wa_number($phone); if ($to === '') { wa_log("$ref skip: bad number"); return ['ok' => false, 'error' => 'bad number']; }
  $body = ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template', 'template' => [
    'name' => $tpl, 'language' => ['code' => $lang !== '' ? $lang : (string)cfg('wa_lang', 'en')]]];
  if ($params) $body['template']['components'] = [['type' => 'body', 'parameters' => array_map(fn($v) => ['type' => 'text', 'text' => mb_substr(trim(preg_replace('/\s+/', ' ', (string)$v)), 0, 300)], $params)]];
  $ch = curl_init('https://graph.facebook.com/' . cfg('wa_api_version', 'v25.0') . '/' . rawurlencode((string)cfg('wa_phone_id')) . '/messages');
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . cfg('wa_token'), 'Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
  $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
  $j = json_decode((string)$res, true) ?: [];
  $tail = '…' . substr($to, -4);
  if ($code >= 200 && $code < 300 && !empty($j['messages'][0]['id'])) { wa_log("$ref $tpl to $tail sent"); return ['ok' => true, 'id' => $j['messages'][0]['id']]; }
  $msg = $j['error']['message'] ?? ($err ?: "HTTP $code"); wa_log("$ref $tpl to $tail FAILED: " . mb_substr($msg, 0, 200));
  return ['ok' => false, 'error' => $msg];
}
/* Short link for WhatsApp buttons: /o/<ref>.<key> (same check as open.php) */
function open_short(array $o): string { return $o['ref'] . '.' . open_key($o); }
/* A richer template: optional image header, body texts, optional URL-button suffix. Returns like wa_template. */
function wa_rich(string $phone, string $tpl, array $params, string $ref, ?string $image = null, ?string $btn = null): array {
  if (!wa_enabled()) return ['ok' => false, 'error' => 'WhatsApp not set up'];
  $to = wa_number($phone); if ($to === '') { wa_log("$ref skip: bad number"); return ['ok' => false, 'error' => 'bad number']; }
  $comp = [];
  if ($image) $comp[] = ['type' => 'header', 'parameters' => [['type' => 'image', 'image' => ['link' => $image]]]];
  if ($params) $comp[] = ['type' => 'body', 'parameters' => array_map(fn($v) => ['type' => 'text', 'text' => mb_substr(trim(preg_replace('/\s+/', ' ', (string)$v)), 0, 300)], $params)];
  if ($btn !== null) $comp[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $btn]]];
  $body = ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template', 'template' => ['name' => $tpl, 'language' => ['code' => (string)cfg('wa_lang_v2', cfg('wa_lang', 'en'))], 'components' => $comp]];
  $ch = curl_init('https://graph.facebook.com/' . cfg('wa_api_version', 'v25.0') . '/' . rawurlencode((string)cfg('wa_phone_id')) . '/messages');
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . cfg('wa_token'), 'Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
  $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
  $j = json_decode((string)$res, true) ?: []; $tail = '…' . substr($to, -4);
  if ($code >= 200 && $code < 300 && !empty($j['messages'][0]['id'])) { wa_log("$ref $tpl to $tail sent"); return ['ok' => true, 'id' => $j['messages'][0]['id']]; }
  $msg = $j['error']['message'] ?? ($err ?: "HTTP $code"); wa_log("$ref $tpl to $tail FAILED: " . mb_substr($msg, 0, 200));
  return ['ok' => false, 'error' => $msg, 'code' => (int)($j['error']['code'] ?? 0)];
}
/* page ready / change live: only for customers who opted in; never blocks the email.
   Uses the new branded templates (image card + "Open your page" button) once Meta has approved them,
   otherwise the original plain templates. */
function wa_ready(array &$o, string $kind = 'ready'): void {
  if (empty($o['wa_optin']) || !wa_enabled()) return;
  $ref = (string)($o['ref'] ?? ''); $name = first_name((string)$o['name']); $to = trim((string)$o['recipient']) !== '' ? (string)$o['recipient'] : 'someone special';
  $v2 = $kind === 'change' ? (string)cfg('wa_tpl_change_v2', 'dearest_change_v2') : (string)cfg('wa_tpl_ready_v2', 'dearest_ready_v2');
  $img = SITE . '/assets/wa/' . ($kind === 'change' ? 'change' : 'ready') . '.jpg';
  $r = wa_rich((string)$o['phone'], $v2, [$name, $to], $ref, $img, open_short($o));
  if (!$r['ok'] && in_array($r['code'] ?? 0, [132001, 132000, 132012, 132015, 132016], true)) {   // new template not approved yet (or changed): fall back
    $tpl = $kind === 'change' ? (string)cfg('wa_tpl_change', 'dearest_change_ready') : (string)cfg('wa_tpl_ready', 'dearest_page_ready');
    $r = wa_template((string)$o['phone'], $tpl, [$name, $to, SITE . '/o/' . open_short($o)], $ref);
  }
  $o['wa'][] = ['at' => time(), 'kind' => $kind, 'ok' => $r['ok']] + ($r['ok'] ? [] : ['error' => mb_substr($r['error'], 0, 160)]);
}
/* order paid: "we've started" message (only once the dearest_order_received template is approved; otherwise just logged) */
function wa_received(array &$o): void {
  if (empty($o['wa_optin']) || !wa_enabled() || !empty($o['wa_received'])) return;
  $to = trim((string)$o['recipient']) !== '' ? (string)$o['recipient'] : 'someone special';
  $r = wa_rich((string)$o['phone'], (string)cfg('wa_tpl_received', 'dearest_order_received'), [first_name((string)$o['name']), $to, (string)$o['ref']], (string)$o['ref'], SITE . '/assets/wa/received.jpg');
  $o['wa_received'] = time(); $o['wa'][] = ['at' => time(), 'kind' => 'received', 'ok' => $r['ok']] + ($r['ok'] ? [] : ['error' => mb_substr($r['error'], 0, 160)]);
}

/* Is this browser signed in to the admin dashboard? (reads the admin session without keeping it open) */
function is_admin_browser(): bool {
  if (empty($_COOKIE['dearest_admin']) || !preg_match('/^[a-zA-Z0-9,-]{20,128}$/', (string)$_COOKIE['dearest_admin'])) return false;
  $f = priv_dir() . '/sessions/sess_' . $_COOKIE['dearest_admin']; if (!is_file($f)) return false;
  $raw = (string)@file_get_contents($f); $auth = json_decode((string)@file_get_contents(priv_dir() . '/admin.json'), true) ?: [];
  if ($raw === '' || empty($auth['hash'])) return false;
  $ok = ['admin' => (bool)preg_match('/(^|;)admin\|b:1;/', $raw), 'seen' => preg_match('/(^|;)seen\|i:(\d+);/', $raw, $m1) ? (int)$m1[2] : 0,
    'ttl' => preg_match('/(^|;)ttl\|i:(\d+);/', $raw, $m2) ? (int)$m2[2] : 8 * 3600, 'pw' => preg_match('/(^|;)pw\|s:\d+:"([^"]*)";/', $raw, $m3) ? $m3[2] : ''];
  return !empty($ok['admin']) && ($ok['seen'] ?? 0) > time() - (int)($ok['ttl'] ?? 8 * 3600) && ($ok['pw'] ?? '') === substr($auth['hash'], -12);
}
/* Dearie Studio is open to everyone only when the owner switches it on ('studio_open' => true in secrets),
   and always on the staging site; until then only the signed-in admin can see and use it. */
function studio_open(): bool {
  static $o = null; if ($o !== null) return $o;
  $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
  return $o = (bool)cfg('studio_open', false) || str_starts_with($host, 'staging.') || ((bool)cfg('mock') && !cfg('studio_test_closed')) || is_admin_browser();
}
