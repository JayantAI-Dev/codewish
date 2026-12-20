<?php
/* Admin dashboard API. Password is set once with the setup key, stored hashed in ../private/admin.json. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/stats.php';

header('X-Robots-Tag: noindex, nofollow');
const ADMIN_REMEMBER = 30 * 86400;   // "remember this device"
const ADMIN_IDLE = 8 * 3600;         // otherwise log out after 8 hours without use
$sd = priv_dir() . '/sessions'; if (!is_dir($sd)) @mkdir($sd, 0700, true);
session_save_path($sd);              // our own folder, so the host's cleanup can't log people out early
ini_set('session.gc_maxlifetime', (string)ADMIN_REMEMBER);
ini_set('session.use_strict_mode', '1');
session_name('dearest_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !cfg('mock'), 'httponly' => true, 'samesite' => 'Lax']);
session_start();
function admin_login(array $auth, bool $remember): void {
  session_regenerate_id(true);
  $_SESSION = ['admin' => true, 'seen' => time(), 'pw' => substr($auth['hash'], -12), 'ttl' => $remember ? ADMIN_REMEMBER : ADMIN_IDLE];
  if ($remember) setcookie(session_name(), session_id(), ['expires' => time() + ADMIN_REMEMBER, 'path' => '/', 'secure' => !cfg('mock'), 'httponly' => true, 'samesite' => 'Lax']);
}

$authFile = priv_dir() . '/admin.json';
$auth = is_file($authFile) ? (json_decode((string)file_get_contents($authFile), true) ?: []) : [];
$method = $_SERVER['REQUEST_METHOD'];
$a = (string)($_GET['a'] ?? '');
$in = [];
if ($method === 'POST') {
  if (($_SERVER['HTTP_X_DEAREST'] ?? '') !== 'admin') fail('Forbidden', 403);   // blocks cross-site form posts
  $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
}
$logged = !empty($_SESSION['admin']) && ($_SESSION['seen'] ?? 0) > time() - (int)($_SESSION['ttl'] ?? ADMIN_IDLE) && ($_SESSION['pw'] ?? '') === substr($auth['hash'] ?? '', -12);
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
    admin_login($auth, true);
    json_out(['ok' => true]);

  case 'login':
    if ($method !== 'POST') fail('Use POST', 405);
    rate_limit('admin-login', 6, 900, 'Too many tries. Wait 15 minutes and try again.');
    $pw = (string)($in['password'] ?? '');
    if (empty($auth['hash']) || !password_verify($pw, $auth['hash'])) { usleep(400000); fail('Wrong password.', 401); }
    admin_login($auth, !empty($in['remember']));
    json_out(['ok' => true]);

  case 'forgot':   // emails a one-time reset link to the alert addresses (never to an address typed here)
    if ($method !== 'POST') fail('Use POST', 405);
    rate_limit('admin-forgot', 3, 3600, 'A reset link was sent recently. Check your inbox and spam, or try again in an hour.');
    if (empty($auth['hash'])) fail('No password is set yet. Use your setup link.', 409);
    $tok = bin2hex(random_bytes(24));
    $auth['reset'] = ['h' => hash('sha256', $tok), 'exp' => time() + 1800];
    file_put_contents($authFile, json_encode($auth), LOCK_EX); @chmod($authFile, 0600);
    $link = SITE . '/admin/?reset=' . $tok; $sent = 0;
    foreach (owner_emails() as $e) $sent += send_mail($e, 'Reset your Dearest dashboard password', mail_layout('Reset your password',
      '<p style="margin:0 0 10px">Someone (hopefully you) asked to reset the password for the Dearest dashboard.</p><p style="margin:0">This link works once and expires in 30 minutes. If you didn\'t ask for it, ignore this email and your password stays the same.</p>',
      'Set a new password', $link, ['owner' => true, 'kicker' => 'Dashboard security'])) ? 1 : 0;
    if (!$sent) fail('The reset email could not be sent. Check the mail settings.', 500);
    $mask = array_map(fn($e) => preg_replace('/^(.).*?(.)@/', '$1•••$2@', $e), owner_emails());
    json_out(['ok' => true, 'sent_to' => $mask]);

  case 'reset':
    if ($method !== 'POST') fail('Use POST', 405);
    rate_limit('admin-reset', 8, 900);
    $tok = (string)($in['token'] ?? ''); $r = $auth['reset'] ?? null;
    if (!$r || !preg_match('/^[a-f0-9]{48}$/', $tok) || !hash_equals($r['h'], hash('sha256', $tok)) || time() > $r['exp']) fail('This reset link has expired or was already used. Ask for a new one.', 403);
    $pw = (string)($in['password'] ?? ''); if (strlen($pw) < 10) fail('Use at least 10 characters.');
    $auth['hash'] = password_hash($pw, PASSWORD_DEFAULT); $auth['set'] = time(); unset($auth['reset']);
    file_put_contents($authFile, json_encode($auth), LOCK_EX);
    admin_login($auth, true);   // other devices are logged out
    notify_owner('Your Dearest dashboard password was changed', mail_layout('Password changed', '<p style="margin:0">The dashboard password was just reset. If this wasn\'t you, reset it again right away and check who can read your alert inboxes.</p>', 'Open dashboard', SITE . '/admin/', ['owner' => true, 'kicker' => 'Dashboard security']));
    json_out(['ok' => true]);

  case 'logout':
    $_SESSION = []; session_destroy(); setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'secure' => !cfg('mock'), 'httponly' => true, 'samesite' => 'Lax']); json_out(['ok' => true]);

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
      'launch_left' => launch_left(), 'prices' => ['base' => PRICE_REGULAR['Birthday surprise'], 'extra' => EXTRA_PRICE, 'revision' => REVISION_PRICE]]);

  case 'journeys':  // how far people got in the order form
    $need(); json_out(journeys_list((int)($_GET['days'] ?? 30)));

  case 'traffic':   // visitors and traffic for the last N days
    $need(); json_out(stats_summary((int)($_GET['days'] ?? 30)));

  case 'cupid':   // Dearest Circle: every member, their orders and money
    $need();
    $led = cupid_ledger(); $out = []; $tot = ['members' => 0, 'orders' => 0, 'earned' => 0, 'bonus' => 0, 'pending' => 0, 'paid' => 0, 'due' => 0];
    foreach (cupid_all() as $m) {
      $orders = $led[$m['code']] ?? []; $s = cupid_summary($m, $orders);
      $out[] = ['code' => $m['code'], 'name' => $m['name'], 'email' => $m['email'], 'joined' => $m['joined'], 'paused' => !empty($m['paused']),
        'payout' => cupid_payout_text($m), 'method' => $m['method'], 'upi' => $m['upi'] ?? '', 'bank' => $m['bank'] ?? null,
        'payouts' => array_reverse($m['payouts'] ?? []), 'bonuses' => array_reverse($m['bonuses'] ?? []), 'orders' => $orders, 'order_count' => $s['orders']] + $s;
      $tot['members']++; foreach (['orders', 'earned', 'bonus', 'pending', 'paid'] as $k) $tot[$k] += $s[$k]; $tot['due'] += max(0, $s['due']);
    }
    usort($out, fn($a, $b) => [$b['due'], $b['earned'], $b['joined']] <=> [$a['due'], $a['earned'], $a['joined']]);
    $next = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
    if (!($next->format('N') === '5' && (int)$next->format('G') < 22)) $next = $next->modify('next friday');
    json_out(['ok' => true, 'members' => $out, 'totals' => $tot, 'rate' => CUPID_RATE, 'next_payout' => $next->format('D j M') . ', 8 to 10 pm']);

  case 'cupid_pay':   // record a payout you have just sent (and email the member)
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $code = cupid_norm((string)($in['code'] ?? '')); $amt = (int)($in['amount'] ?? 0); $note = clean((string)($in['note'] ?? ''), 80);
    $m = cupid_find($code); if (!$m) fail('Member not found.', 404);
    if ($amt < 1) fail('Enter the amount you sent.');
    $m = cupid_update(function (array &$all) use ($code, $amt, $note) {   // checked inside the lock, so a double click can't pay twice
      $s = cupid_summary($all[$code], cupid_ledger()[$code] ?? []);
      if ($amt > $s['due']) return null;
      $all[$code]['payouts'][] = ['amount' => $amt, 'at' => time(), 'note' => $note]; return $all[$code];
    });
    if (!$m) fail('That is more than this member is owed right now. Refresh the page and check the amount.');
    mail_cupid_paid($m, $amt, $note);
    json_out(['ok' => true]);

  case 'cupid_bonus':   // a surprise bonus: added to what they're owed, paid with the next Friday payout
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $code = cupid_norm((string)($in['code'] ?? '')); $amt = (int)($in['amount'] ?? 0); $note = clean((string)($in['note'] ?? ''), 120);
    if ($amt < 1 || $amt > 100000) fail('Enter a bonus amount in rupees.');
    $m = cupid_update(function (array &$all) use ($code, $amt, $note) {
      if (!isset($all[$code])) return null; $all[$code]['bonuses'][] = ['amount' => $amt, 'at' => time(), 'note' => $note]; return $all[$code];
    });
    if (!$m) fail('Member not found.', 404);
    mail_cupid_bonus($m, $amt, $note);
    json_out(['ok' => true]);

  case 'cupid_bonus_undo':
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $code = cupid_norm((string)($in['code'] ?? '')); $at = (int)($in['at'] ?? 0);
    $done = cupid_update(function (array &$all) use ($code, $at) {
      if (!isset($all[$code])) return false; $n = count($all[$code]['bonuses'] ?? []);
      $all[$code]['bonuses'] = array_values(array_filter($all[$code]['bonuses'] ?? [], fn($p) => (int)$p['at'] !== $at));
      return count($all[$code]['bonuses']) < $n;
    });
    if (!$done) fail('Bonus not found.', 404);
    json_out(['ok' => true]);

  case 'cupid_undo':   // remove a payout recorded by mistake
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $code = cupid_norm((string)($in['code'] ?? '')); $at = (int)($in['at'] ?? 0);
    $done = cupid_update(function (array &$all) use ($code, $at) {
      if (!isset($all[$code])) return false; $n = count($all[$code]['payouts'] ?? []);
      $all[$code]['payouts'] = array_values(array_filter($all[$code]['payouts'] ?? [], fn($p) => (int)$p['at'] !== $at));
      return count($all[$code]['payouts']) < $n;
    });
    if (!$done) fail('Payout not found.', 404);
    json_out(['ok' => true]);

  case 'cupid_pause':   // a paused code stops working for new orders (rewards already earned stay)
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $code = cupid_norm((string)($in['code'] ?? '')); $on = !empty($in['paused']);
    $ok = cupid_update(function (array &$all) use ($code, $on) { if (!isset($all[$code])) return false; if ($on) $all[$code]['paused'] = time(); else unset($all[$code]['paused']); return true; });
    if (!$ok) fail('Member not found.', 404);
    json_out(['ok' => true]);

  case 'refund':   // mark/unmark refunded (do the actual refund in the Razorpay dashboard)
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $ref = (string)($in['ref'] ?? ''); $on = !empty($in['on']);
    $o = with_lock($ref, function () use ($ref, $on) {
      $o = load_order($ref); if (!$o) fail('Order not found', 404);
      if ($on) $o['refunded'] = time(); else unset($o['refunded']);
      save_order($o); return $o;
    });
    json_out(['ok' => true, 'order' => admin_row($o)]);

  case 'expenses':   // money in vs money out
    $need();
    $st = settings();
    if (!isset($st['expenses'])) {   // first open: the investments made before launch
      $d = strtotime('2026-12-20 12:00 Asia/Kolkata');
      $st['expenses'] = [
        ['id' => 'e1', 'date' => '2026-12-17', 'label' => 'Domain (fromdearest.tech)', 'category' => 'Website', 'paise' => 82100, 'note' => '', 'added' => $d],
        ['id' => 'e2', 'date' => '2026-12-17', 'label' => 'Claude', 'category' => 'Tools', 'paise' => 1200000, 'note' => '', 'added' => $d],
        ['id' => 'e3', 'date' => '2026-12-20', 'label' => 'Instagram ads', 'category' => 'Marketing', 'paise' => 131688, 'note' => '', 'added' => $d],
        ['id' => 'e4', 'date' => '2026-12-18', 'label' => 'Logo design', 'category' => 'Design', 'paise' => 50000, 'note' => '', 'added' => $d],
      ];
      save_settings($st);
    }
    $orders = []; $income = 0; $paidCount = 0; $revRounds = 0;
    foreach (glob(orders_dir() . '/*/order.json') ?: [] as $f) {
      $o = json_decode((string)@file_get_contents($f), true) ?: []; if (empty($o['ref'])) continue;
      $r = admin_row($o); if ($r['revenue'] <= 0) continue;
      $income += $r['revenue'] * 100; $paidCount++;
      $orders[] = ['ref' => $r['ref'], 'date' => date('Y-m-d', (int)$r['paid_at']), 'paid_at' => (int)$r['paid_at'], 'recipient' => $r['recipient'], 'occasion' => $r['occasion'], 'paise' => $r['revenue'] * 100];
    }
    usort($orders, fn($a, $b) => $b['paid_at'] <=> $a['paid_at']);
    $circle = 0; $circleRows = [];
    foreach (cupid_all() as $m) foreach ($m['payouts'] ?? [] as $p) { $circle += (int)$p['amount'] * 100; $circleRows[] = ['date' => date('Y-m-d', (int)$p['at']), 'label' => 'Dearest Circle payout · ' . $m['name'], 'paise' => (int)$p['amount'] * 100]; }
    json_out(['ok' => true, 'expenses' => $st['expenses'], 'income' => $income, 'orders' => $orders, 'paid_orders' => $paidCount, 'circle' => $circle, 'circle_rows' => $circleRows]);

  case 'expense_add':
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $label = clean((string)($in['label'] ?? ''), 80); $cat = clean((string)($in['category'] ?? 'Other'), 30); $note = clean((string)($in['note'] ?? ''), 140);
    $date = (string)($in['date'] ?? date('Y-m-d')); $amt = round((float)($in['amount'] ?? 0) * 100);
    if ($label === '') fail('What was it for?');
    if ($amt < 1 || $amt > 100000000) fail('Enter the amount in rupees, for example 499 or 1316.88.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
    $st = settings(); $st['expenses'][] = ['id' => 'e' . bin2hex(random_bytes(4)), 'date' => $date, 'label' => $label, 'category' => $cat ?: 'Other', 'paise' => (int)$amt, 'note' => $note, 'added' => time()];
    save_settings($st); json_out(['ok' => true]);

  case 'expense_delete':
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $id = (string)($in['id'] ?? ''); $st = settings(); $n = count($st['expenses'] ?? []);
    $st['expenses'] = array_values(array_filter($st['expenses'] ?? [], fn($e) => $e['id'] !== $id));
    if (count($st['expenses']) === $n) fail('Not found.', 404);
    save_settings($st); json_out(['ok' => true]);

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

  case 'push_key':
    $need(); json_out(['ok' => true, 'key' => vapid()['public'], 'devices' => count(push_subs())]);

  case 'push_sub':   // this device wants notifications
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $sub = $in['sub'] ?? []; $ep = (string)($sub['endpoint'] ?? '');
    $host = strtolower((string)parse_url($ep, PHP_URL_HOST));
    if (!preg_match('~^https://~', $ep) || !preg_match('/(^|\.)(googleapis\.com|mozilla\.com|mozaws\.net|windows\.com|notify\.windows\.com|push\.apple\.com)$/', $host)) fail('This browser\'s push service is not supported.');
    $p256 = (string)($sub['keys']['p256dh'] ?? ''); $au = (string)($sub['keys']['auth'] ?? '');
    if (strlen(b64u_dec($p256)) !== 65 || strlen(b64u_dec($au)) !== 16) fail('Bad subscription.');
    $subs = array_values(array_filter(push_subs(), fn($x) => $x['endpoint'] !== $ep));
    if (count($subs) >= 10) array_shift($subs);
    $subs[] = ['endpoint' => $ep, 'keys' => ['p256dh' => $p256, 'auth' => $au], 'device' => clean((string)($in['device'] ?? ''), 60), 'created' => time()];
    push_save($subs);
    json_out(['ok' => true, 'devices' => count($subs)]);

  case 'push_unsub':
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    $ep = (string)($in['endpoint'] ?? '');
    push_save(array_filter(push_subs(), fn($x) => $x['endpoint'] !== $ep));
    json_out(['ok' => true, 'devices' => count(push_subs())]);

  case 'push_test':
    $need(); if ($method !== 'POST') fail('Use POST', 405);
    rate_limit('admin-push-test', 10, 3600);
    [$ok, $bad] = push_all('🔔 Dearest notifications are on', 'You will get a notification for every new order, change request and delivery.', '/admin/', 'test');
    json_out(['ok' => true, 'sent' => $ok, 'failed' => $bad]);

  default:
    fail('Unknown action', 404);
}
