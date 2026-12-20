<?php
/* Public Dearest Circle endpoint.
   POST ?a=join   name, email, method (upi|bank) + details  -> creates a member and emails their code
   GET  ?a=check&code=XXXX                                   -> is this a valid code? (first name only, for the order form) */
declare(strict_types=1);
require __DIR__ . '/cupid.php';
header('Cache-Control: no-store');
$a = (string)($_GET['a'] ?? '');

if ($a === 'check') {
  rate_limit('cupid-check', 60, 600);
  $m = cupid_find((string)($_GET['code'] ?? ''));
  if (!$m || !empty($m['paused'])) json_out(['ok' => true, 'valid' => false]);
  json_out(['ok' => true, 'valid' => true, 'code' => $m['code'], 'first' => explode(' ', $m['name'])[0]]);
}

if ($a !== 'join' || $_SERVER['REQUEST_METHOD'] !== 'POST') fail('Not found', 404);
$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
if (trim((string)($in['website'] ?? '')) !== '') fail('Something went wrong. Please refresh and try again.');   // hidden bot field
rate_limit('cupid-join', 5, 3600, 'Too many sign-ups from this connection. Please try again later.');

$g = fn(string $k, int $max) => clean((string)($in[$k] ?? ''), $max);
$name = $g('name', 80); $email = strtolower($g('email', 120)); $method = $g('method', 10);
if (mb_strlen($name) < 2) fail('Please enter your name.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Please enter a valid email address. Your code is sent there.');
if (empty($in['agree'])) fail('Please tick the box to accept the Dearest Circle terms.');

if ($method === 'upi') {
  $upi = strtolower(preg_replace('/\s+/', '', $g('upi', 80)) ?? '');
  if (!preg_match('/^[a-z0-9][a-z0-9._-]{1,63}@[a-z][a-z0-9.]{1,30}$/', $upi)) fail('Please check your UPI ID. It looks like name@okaxis or 98xxxxxx10@ybl.');
  $pay = ['method' => 'upi', 'upi' => $upi];
} elseif ($method === 'bank') {
  $holder = $g('holder', 80); $acct = preg_replace('/\s+/', '', $g('account', 30)) ?? ''; $ifsc = strtoupper(preg_replace('/\s+/', '', $g('ifsc', 20)) ?? '');
  if (mb_strlen($holder) < 2) fail('Please enter the account holder\'s name.');
  if (!preg_match('/^\d{9,18}$/', $acct)) fail('Please check the account number (9 to 18 digits).');
  if ($acct !== preg_replace('/\s+/', '', (string)($in['account2'] ?? ''))) fail('The two account numbers do not match. Please type it again.');
  if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) fail('Please check the IFSC code. It looks like HDFC0001234.');
  $pay = ['method' => 'bank', 'bank' => ['holder' => $holder, 'account' => $acct, 'ifsc' => $ifsc]];
} else fail('Please choose how you would like to be paid.');

[$member, $isNew] = cupid_update(function (array &$all) use ($name, $email, $pay) {
  foreach ($all as $m) if (strcasecmp($m['email'], $email) === 0) return [$m, false];   // one membership per email
  $code = cupid_new_code($name, $all);
  $all[$code] = ['code' => $code, 'name' => $name, 'email' => $email] + $pay + ['joined' => time(), 'payouts' => [], 'ip_hash' => substr(hash('sha256', client_ip()), 0, 12)];
  return [$all[$code], true];
});
mail_cupid_welcome($member);
if ($isNew) notify_owner("💌 New Circle member: {$member['name']} ({$member['code']})", mail_layout('New Dearest Circle member',
  '<p style="margin:0">' . h($member['name']) . ' just joined the Dearest Circle.</p>', 'Open Dearest Circle', SITE . '/admin/circle/',
  ['owner' => true, 'kicker' => 'Owner alert', 'card' => ['Name' => h($member['name']), 'Code' => h($member['code']), 'Payout' => h(cupid_payout_short($member))]]),
  "{$member['name']} joined with code {$member['code']}.");

/* An existing member gets their code by email only, never on screen, so nobody can look up someone else's code. */
json_out($isNew ? ['ok' => true, 'new' => true, 'code' => $member['code'], 'link' => SITE . '/?ref=' . $member['code']]
                : ['ok' => true, 'new' => false]);
