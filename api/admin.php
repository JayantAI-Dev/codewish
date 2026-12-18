<?php
/* Admin dashboard API. Password is set once with the setup key, stored hashed in ../private/admin.json. */
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('X-Robots-Tag: noindex, nofollow');
session_name('dearest_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !cfg('mock'), 'httponly' => true, 'samesite' => 'Strict']);
ini_set('session.use_strict_mode', '1');
session_start();

$authFile = priv_dir() . '/admin.json';
$auth = is_file($authFile) ? (json_decode((string)file_get_contents($authFile), true) ?: []) : [];
$method = $_SERVER['REQUEST_METHOD'];
$a = (string)($_GET['a'] ?? '');
$in = [];
if ($method === 'POST') {
  if (($_SERVER['HTTP_X_DEAREST'] ?? '') !== 'admin') fail('Forbidden', 403);   // blocks cross-site form posts
  $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
}
$logged = !empty($_SESSION['admin']) && ($_SESSION['seen'] ?? 0) > time() - 8 * 3600 && ($_SESSION['pw'] ?? '') === substr($auth['hash'] ?? '', -12);
if ($logged) $_SESSION['seen'] = time();
$need = function () use (&$logged) { if (!$logged) fail('Please log in again.', 401); };

switch ($a) {
  case 'me':
    json_out(['ok' => true, 'logged' => $logged, 'setup_needed' => empty($auth['hash'])]);

  case 'setup':   // one time only: needs the setup key, and works only while no password exists
    if ($method !== 'POST') fail('Use POST', 405);
    rate_limit('admin-setup', 5, 900);
    if (!empty($auth['hash'])) fail('A password is already set. Log in instead.', 409);
    if (!hash_equals((string)cfg('cron_key', bin2hex(random_bytes(8))), (string)($in['key'] ?? ''))) fail('This setup link is not valid.', 403);
    $pw = (string)($in['password'] ?? '');
    if (strlen($pw) < 10) fail('Use at least 10 characters.');
    $auth = ['hash' => password_hash($pw, PASSWORD_DEFAULT), 'set' => time()];
    file_put_contents($authFile, json_encode($auth), LOCK_EX); @chmod($authFile, 0600);
    session_regenerate_id(true); $_SESSION = ['admin' => true, 'seen' => time(), 'pw' => substr($auth['hash'], -12)];
    json_out(['ok' => true]);

  case 'login':
    if ($method !== 'POST') fail('Use POST', 405);
    rate_limit('admin-login', 6, 900, 'Too many tries. Wait 15 minutes and try again.');
    $pw = (string)($in['password'] ?? '');
    if (empty($auth['hash']) || !password_verify($pw, $auth['hash'])) { usleep(400000); fail('Wrong password.', 401); }
    session_regenerate_id(true); $_SESSION = ['admin' => true, 'seen' => time(), 'pw' => substr($auth['hash'], -12)];
    json_out(['ok' => true]);

  case 'logout':
    $_SESSION = []; session_destroy(); json_out(['ok' => true]);

  case 'password':
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    rate_limit('admin-pw', 5, 900);
    if (!password_verify((string)($in['current'] ?? ''), $auth['hash'])) fail('Your current password is not right.', 401);
    $pw = (string)($in['password'] ?? ''); if (strlen($pw) < 10) fail('Use at least 10 characters.');
    $auth['hash'] = password_hash($pw, PASSWORD_DEFAULT); $auth['set'] = time();
    file_put_contents($authFile, json_encode($auth), LOCK_EX);
    session_regenerate_id(true); $_SESSION['pw'] = substr($auth['hash'], -12);   // other devices are logged out
    json_out(['ok' => true]);

  case 'orders':
    $need();
    $rows = [];
    foreach (glob(orders_dir() . '/*/order.json') ?: [] as $f) { $o = json_decode((string)file_get_contents($f), true); if ($o) $rows[] = admin_row($o); }
    usort($rows, fn($x, $y) => $y['created'] <=> $x['created']);
    json_out(['ok' => true, 'orders' => $rows, 'now' => time(), 'settings' => ['alert_emails' => owner_emails()],
      'prices' => ['base' => BASE_PRICE, 'extra' => EXTRA_PRICE, 'revision' => REVISION_PRICE]]);

  case 'refund':   // mark/unmark refunded (do the actual refund in the Razorpay dashboard)
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $ref = (string)($in['ref'] ?? ''); $on = !empty($in['on']);
    $o = with_lock($ref, function () use ($ref, $on) {
      $o = load_order($ref); if (!$o) fail('Order not found', 404);
      if ($on) $o['refunded'] = time(); else unset($o['refunded']);
      save_order($o); return $o;
    });
    json_out(['ok' => true, 'order' => admin_row($o)]);

  case 'settings':
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $emails = array_values(array_unique(array_map('strtolower', array_filter(array_map('trim', (array)($in['alert_emails'] ?? [])), fn($e) => (bool)filter_var($e, FILTER_VALIDATE_EMAIL)))));
    if (!$emails) fail('Add at least one valid email.');
    if (count($emails) > 5) fail('Up to 5 emails.');
    $s = settings(); $s['alert_emails'] = $emails; save_settings($s);
    json_out(['ok' => true, 'settings' => ['alert_emails' => $emails]]);

  case 'test_email':
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    rate_limit('admin-test-mail', 5, 3600);
    $res = [];
    foreach (owner_emails() as $e) {
      $ok = send_mail($e, 'Test alert from Dearest ✉️', mail_layout('Alerts are working', '<p style="margin:0">This is a test from your Dearest dashboard. New orders, change requests, deliveries and problems will arrive at this address.</p>', 'Open dashboard', SITE . '/admin/',
        ['owner' => true, 'kicker' => 'Test email', 'hero' => 'envelope', 'card' => ['Sent to' => h($e), 'Sent at' => date('j M Y, g:i a'), 'Sent via' => cfg('smtp_pass') ? 'hello@ mailbox (SMTP)' : 'web server mail']]));
      $res[] = ['email' => $e, 'ok' => $ok, 'error' => $ok ? '' : $GLOBALS['MAIL_LAST_ERROR']];
    }
    json_out(['ok' => true, 'sent_to' => owner_emails(), 'results' => $res, 'smtp' => (bool)cfg('smtp_pass')]);

  case 'mail_diag':   // shows only facts about the settings, never the password itself
    $need();
    $pw = (string)cfg('smtp_pass', '');
    json_out(['ok' => true, 'from' => cfg('mail_from'), 'user' => cfg('smtp_user', cfg('mail_from')), 'host' => cfg('smtp_host', 'smtp.hostinger.com'), 'port' => cfg('smtp_port', 465),
      'pass_length' => strlen($pw), 'pass_trimmed_length' => strlen(trim($pw)), 'pass_has_quote_or_dollar' => (bool)preg_match('/[\'"$\\]/', $pw),
      'secrets_modified' => date('c', (int)@filemtime(priv_dir() . '/secrets.php'))]);

  default:
    fail('Unknown action', 404);
}
