<?php
/* Revisions: 3 free rounds after delivery, then ₹49 each (paid through Razorpay, confirmed by verify.php). */
declare(strict_types=1);
require __DIR__ . '/lib.php';

rate_limit($_SERVER['REQUEST_METHOD'] === 'POST' ? 'revise-post' : 'revise-get', $_SERVER['REQUEST_METHOD'] === 'POST' ? 10 : 60, $_SERVER['REQUEST_METHOD'] === 'POST' ? 3600 : 600);
$in = $_SERVER['REQUEST_METHOD'] === 'POST' ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : $_GET;
$ref = (string)($in['o'] ?? ''); $tok = (string)($in['t'] ?? '');
$o = load_order($ref);
if (!preg_match('/^[a-f0-9]{32}$/', $tok) || !$o || !hash_equals($o['token'], $tok) || !empty($o['refunded'])) fail('This link is not valid. Please use the link from your email.', 404);

$usedOf = fn(array $o) => count(array_filter($o['revisions'], fn($r) => empty($r['paid']) && $r['status'] !== 'awaiting_payment' && ($r['kind'] ?? '') !== 'media'));
$pendingOf = fn(array $o) => array_values(array_filter($o['revisions'], fn($r) => in_array($r['status'], ['requested', 'synced'], true)));
$used = $usedOf($o); $pending = $pendingOf($o);
$view = fn(array $o) => ['ok' => true, 'ref' => $o['ref'], 'recipient' => $o['recipient'], 'name' => $o['name'],
  'delivered' => $o['status'] === 'delivered', 'url' => SITE . '/' . $o['slug'] . '/',
  'free_left' => max(0, FREE_REVISIONS - $usedOf($o)), 'price' => REVISION_PRICE, 'pending' => count($pendingOf($o)) > 0,
  'open' => changes_open($o), 'started' => change_deadline($o) > 0, 'deadline' => change_deadline($o) ? ist_time(change_deadline($o)) : '',
  'left_min' => change_deadline($o) ? max(0, (int)ceil((change_deadline($o) - time()) / 60)) : 0, 'open_url' => !empty($o['delivered_at']) ? open_url($o) : '',
  'auto' => !empty($o['delivered_at']) ? ist_time((int)$o['delivered_at'] + CHANGE_AUTOSTART) : '',
  'history' => array_map(fn($r) => ['n' => $r['n'], 'text' => $r['text'], 'status' => in_array($r['status'], ['done', 'emailed'], true) ? 'done' : ($r['status'] === 'awaiting_payment' ? 'unpaid' : 'in progress')], $o['revisions'])];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out($view($o));

$text = clean((string)($in['text'] ?? ''), 3000);
if ($o['status'] !== 'delivered') fail('You can ask for changes once your page has been delivered.');
if (!changes_open($o)) fail('The 2-hour window for changes closed at ' . ist_time(change_deadline($o)) . ', so changes can no longer be sent from here. Need something changed? Email hello@fromdearest.tech and we will see what we can do.');
if ($pending) fail('Your last change is still being made. You can send the next one once it is live.');
if (mb_strlen($text) < 10) fail('Please describe the change in a bit more detail.');

$res = with_lock($ref, function () use ($ref, $text, $used) {
  $o = load_order($ref);
  $o['revisions'] = array_values(array_filter($o['revisions'], fn($r) => $r['status'] !== 'awaiting_payment'));
  $n = count($o['revisions']) + 1;
  $r = ['n' => $n, 'text' => $text, 'created' => time(), 'paid' => false];
  if ($used < FREE_REVISIONS) {
    $r['status'] = 'requested'; $o['revisions'][] = $r; save_order($o); revision_ack($o, $r);
    return ['o' => $o, 'pay' => null];
  }
  $rz = rzp('POST', 'orders', ['amount' => REVISION_PRICE * 100, 'currency' => 'INR', 'receipt' => "$ref-R$n", 'notes' => ['ref' => $ref, 'revision' => $n]]);
  $r['status'] = 'awaiting_payment'; $r['rzp_order_id'] = $rz['id']; $o['revisions'][] = $r; save_order($o);
  return ['o' => $o, 'pay' => ['key' => cfg('rzp_key_id'), 'rzp_order_id' => $rz['id'], 'amount' => REVISION_PRICE,
    'prefill' => ['name' => $o['name'], 'email' => $o['email'], 'contact' => $o['phone']]]];
});
json_out(array_merge($view($res['o']), ['pay' => $res['pay']]));
