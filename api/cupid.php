<?php
/* Dearest Circle: people share their code, and earn 10% of every order placed with it,
   once that page is delivered. Paid out by the team every Friday, 8 to 10 pm IST.
   Members and payouts live in ../private/cupid.json. Earnings are always worked out from the orders themselves,
   so a refund or a late delivery can never leave the numbers out of step. Not reachable from the web (.htaccess). */
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

const CUPID_NAME = 'Dearest Circle';
const CUPID_RATE = 10;                       // starting percent of the order amount
/* Rate grows with successful (delivered, not refunded) websites: 1st to 25th 10%, 26th to 50th 15%, 51st onwards 20%. */
const CUPID_TIERS = [[0, 10], [25, 15], [50, 20]];
function cupid_rate_for(int $n): int { $r = CUPID_RATE; foreach (CUPID_TIERS as [$after, $pct]) if ($n > $after) $r = $pct; return $r; }   // $n = 1-based position
function cupid_next_tier(int $done): ?array { foreach (CUPID_TIERS as [$after, $pct]) if ($done < $after) return ['left' => $after - $done, 'rate' => $pct]; return null; }
const CUPID_CODE_CHARS = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';   // no 0/O, 1/I/L mix-ups
const CUPID_PAGE = SITE . '/circle/';

function cupid_file(): string { return priv_dir() . '/cupid.json'; }
function cupid_all(): array { $f = cupid_file(); return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : []; }
/* Read-modify-write under a lock. $fn gets the members array by reference. */
function cupid_update(callable $fn) {
  $f = cupid_file(); $h = fopen("$f.lock", 'c'); flock($h, LOCK_EX);
  try {
    $all = cupid_all(); $r = $fn($all);
    file_put_contents("$f.tmp", json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX); rename("$f.tmp", $f); @chmod($f, 0600);
    return $r;
  } finally { flock($h, LOCK_UN); fclose($h); }
}
function cupid_norm(string $c): string { return preg_replace('/[^A-Z0-9]/', '', strtoupper($c)) ?? ''; }
function cupid_find(string $code): ?array { $c = cupid_norm($code); return $c !== '' ? (cupid_all()[$c] ?? null) : null; }
function cupid_by_email(string $email): ?array {
  foreach (cupid_all() as $m) if (strcasecmp($m['email'], $email) === 0) return $m;
  return null;
}
/* Finds a member code anywhere in what the customer typed ("PRIYA7K", "priya-7k", "Priya, code PRIYA7K"). */
function cupid_match(string $typed): ?array {
  if (trim($typed) === '') return null;
  $all = cupid_all(); if (!$all) return null;
  $cands = [cupid_norm($typed)];
  if (preg_match_all('/[A-Za-z0-9-]{4,16}/', $typed, $m)) foreach ($m[0] as $t) $cands[] = cupid_norm($t);
  foreach ($cands as $c) if ($c !== '' && isset($all[$c]) && empty($all[$c]['paused'])) return $all[$c];
  return null;
}
function cupid_new_code(string $name, array $taken): string {
  $first = strtoupper(preg_replace('/[^A-Za-z]/', '', explode(' ', trim($name))[0] ?? '') ?? '');
  $first = substr($first !== '' ? $first : 'LOVE', 0, 6);
  for ($i = 0; $i < 50; $i++) {
    $s = ''; for ($k = 0; $k < 3; $k++) $s .= CUPID_CODE_CHARS[random_int(0, strlen(CUPID_CODE_CHARS) - 1)];
    if (!isset($taken[$first . $s])) return $first . $s;
  }
  return 'LOVE' . strtoupper(bin2hex(random_bytes(3)));
}
/* This order's reward and rate, exactly as the member's ledger counts it (tier depends on their other websites). */
function cupid_order_reward(array $o): array {
  foreach (cupid_ledger()[$o['cupid']['code'] ?? ''] ?? [] as $x) if ($x['ref'] === $o['ref']) return ['reward' => $x['reward'], 'rate' => $x['rate']];
  return ['reward' => (int)round((int)$o['amount'] * CUPID_RATE / 100), 'rate' => CUPID_RATE];
}
function cupid_commission(array $o): int { return cupid_order_reward($o)['reward']; }
function cupid_payout_text(array $m): string {
  return $m['method'] === 'bank'
    ? 'Bank transfer · ' . $m['bank']['holder'] . ' · A/c ' . $m['bank']['account'] . ' · IFSC ' . $m['bank']['ifsc']
    : 'UPI · ' . $m['upi'];
}
function cupid_payout_short(array $m): string {
  return $m['method'] === 'bank' ? 'Bank account ending ' . substr($m['bank']['account'], -4) : 'UPI ' . $m['upi'];
}

/* Every order placed with a code, and what it means for that member right now.
   state: pending (paid, page not delivered yet) · earned (delivered) · refunded · self (own code: no reward) */
function cupid_ledger(): array {
  $by = [];
  foreach (glob(orders_dir() . '/*/order.json') ?: [] as $f) {
    $o = json_decode((string)@file_get_contents($f), true) ?: [];
    if (empty($o['cupid']['code']) || empty($o['paid_at'])) continue;   // unpaid checkouts never count
    $state = !empty($o['cupid']['self']) ? 'self' : (!empty($o['refunded']) ? 'refunded' : (($o['status'] ?? '') === 'delivered' ? 'earned' : 'pending'));
    $by[$o['cupid']['code']][] = ['ref' => $o['ref'], 'customer' => $o['name'], 'occasion' => $o['occasion'], 'amount' => (int)$o['amount'],
      'reward' => 0, 'rate' => 0, 'n' => 0, 'state' => $state,
      'paid_at' => (int)$o['paid_at'], 'delivered_at' => (int)($o['delivered_at'] ?? 0)];
  }
  foreach ($by as &$l) {
    /* tiers: delivered websites are numbered in delivery order; orders still waiting follow in payment order (their rate is the expected one) */
    usort($l, fn($a, $b) => [$a['state'] !== 'earned', $a['delivered_at'] ?: PHP_INT_MAX, $a['paid_at']] <=> [$b['state'] !== 'earned', $b['delivered_at'] ?: PHP_INT_MAX, $b['paid_at']]);
    $n = 0;
    foreach ($l as &$x) {
      if (!in_array($x['state'], ['earned', 'pending'], true)) continue;
      $x['n'] = ++$n; $x['rate'] = cupid_rate_for($n); $x['reward'] = (int)round($x['amount'] * $x['rate'] / 100);
    }
    unset($x);
    usort($l, fn($a, $b) => $b['paid_at'] <=> $a['paid_at']);
  }
  unset($l);
  return $by;
}
/* Member summary: earned = delivered, not refunded. due = earned minus everything already paid (negative = paid ahead, e.g. a later refund). */
function cupid_summary(array $m, array $orders): array {
  $earned = 0; $pending = 0;
  foreach ($orders as $x) { if ($x['state'] === 'earned') $earned += $x['reward']; elseif ($x['state'] === 'pending') $pending += $x['reward']; }
  $paid = array_sum(array_map(fn($p) => (int)$p['amount'], $m['payouts'] ?? []));
  $bonus = array_sum(array_map(fn($p) => (int)$p['amount'], $m['bonuses'] ?? []));
  $done = count(array_filter($orders, fn($x) => $x['state'] === 'earned'));
  return ['earned' => $earned, 'bonus' => $bonus, 'pending' => $pending, 'paid' => $paid, 'due' => $earned + $bonus - $paid,
    'orders' => count(array_filter($orders, fn($x) => $x['state'] !== 'self')), 'delivered' => $done,
    'rate' => cupid_rate_for($done + 1), 'next_tier' => cupid_next_tier($done)];
}

/* ---------- emails to members ---------- */
function cupid_terms_html(): string {
  return '<p style="margin:20px 0 0;font-size:14px;line-height:1.6;color:#6b4a55"><b>How payouts work:</b> you earn ' . CUPID_RATE . '% of every order placed with your code, <b>15% after 25 successful websites</b> and <b>20% after 50</b>, plus the odd surprise bonus. '
    . 'Your reward is confirmed once that website is <b>successfully delivered</b>, and we pay out every <b>Friday between 8 and 10 pm</b> (IST) to the payout method you gave us. '
    . 'Using your own code for your own order does not earn a reward, and refunded orders are not counted.</p>';
}
function mail_cupid_welcome(array $m): void {
  $link = SITE . '/?ref=' . rawurlencode($m['code']);
  send_mail($m['email'], "💌 Welcome to the " . CUPID_NAME . "! Your code is {$m['code']}", mail_layout('Your Circle code',
    '<p style="margin:0">Hi ' . h(explode(' ', $m['name'])[0]) . ', you are now part of the Dearest Circle! Share your code with friends and family. Every time someone orders a Dearest page with it, you earn <b>' . CUPID_RATE . '% of their order</b>.</p>',
    'Share your link', $link,
    ['kicker' => CUPID_NAME, 'hero' => 'gift', 'pre' => "Your Circle code is {$m['code']}. Share it and earn " . CUPID_RATE . '% on every order.',
     'card' => ['Your code' => '<span style="font-size:22px;letter-spacing:2px">' . h($m['code']) . '</span>', 'Your link' => '<a href="' . h($link) . '" style="color:#a3174a">' . h(str_replace('https://', '', $link)) . '</a>',
       'You earn' => CUPID_RATE . '% of every order placed with your code<br><span style="font-weight:400;color:#6b4a55">15% after 25 successful websites, 20% after 50, plus surprise bonuses</span>', 'Payout to' => h(cupid_payout_short($m)), 'Payout day' => 'Every Friday, 8 to 10 pm, after the website is delivered'],
     'after' => '<p style="margin:20px 0 0;font-size:14.5px;line-height:1.6;color:#2a0d18">Your friends can type <b>' . h($m['code']) . '</b> in the "Circle code" box on the order form, or simply open your link: the code fills in by itself.</p>' . cupid_terms_html()]));
}
function mail_cupid_used(array $o): bool {
  $m = cupid_find($o['cupid']['code'] ?? ''); if (!$m || !empty($o['cupid']['self'])) return true;
  return send_mail($m['email'], '💌 Your code was just used! ₹' . cupid_commission($o) . ' is on its way', mail_layout('Your code was used',
    '<p style="margin:0">Someone just ordered a Dearest page with your code <b>' . h($m['code']) . '</b>. Your reward of <b>₹' . cupid_commission($o) . '</b> will be confirmed as soon as their website is delivered, usually within 4 hours.</p>',
    '', '', ['kicker' => CUPID_NAME, 'pre' => 'Your code was used. ₹' . cupid_commission($o) . ' will be yours once the page is delivered.',
     'card' => ['Order' => h($o['occasion']), 'Order amount' => '₹' . (int)$o['amount'], 'Your reward (' . cupid_order_reward($o)['rate'] . '%)' => '₹' . cupid_commission($o), 'Status' => 'Confirmed when the website is delivered'],
     'after' => cupid_terms_html()]));
}
function mail_cupid_earned(array $o): bool {
  $m = cupid_find($o['cupid']['code'] ?? ''); if (!$m || !empty($o['cupid']['self'])) return true;
  $s = cupid_summary($m, cupid_ledger()[$m['code']] ?? []);
  return send_mail($m['email'], '💰 ₹' . cupid_commission($o) . ' confirmed! Paid this Friday', mail_layout('Reward confirmed',
    '<p style="margin:0">The website ordered with your code has been delivered, so your <b>₹' . cupid_commission($o) . '</b> is confirmed. We will send it on <b>Friday between 8 and 10 pm</b>.</p>',
    'Share your link again', SITE . '/?ref=' . rawurlencode($m['code']),
    ['kicker' => CUPID_NAME, 'pre' => '₹' . cupid_commission($o) . ' confirmed, paid out this Friday 8 to 10 pm.',
     'card' => ['This reward' => '₹' . cupid_commission($o) . ' (' . cupid_order_reward($o)['rate'] . '%)', 'Total to be paid this Friday' => '₹' . max(0, $s['due']), 'Payout to' => h(cupid_payout_short($m)),
       'Successful websites so far' => $s['delivered'] . ($s['next_tier'] ? ' · ' . $s['next_tier']['left'] . ' more to earn ' . $s['next_tier']['rate'] . '%' : ' · you earn the top 20%')],
     'after' => '<p style="margin:20px 0 0;font-size:14.5px;line-height:1.6;color:#2a0d18">Keep sharing: every order with <b>' . h($m['code']) . '</b> earns you another ' . CUPID_RATE . '%.</p>']));
}
function mail_cupid_paid(array $m, int $amount, string $note): void {
  send_mail($m['email'], "💸 We've sent you ₹$amount", mail_layout('Payout sent',
    '<p style="margin:0">Thank you for spreading the love! We have sent your Dearest Circle payout of <b>₹' . $amount . '</b>.</p>', 'Share your link', SITE . '/?ref=' . rawurlencode($m['code']),
    ['kicker' => CUPID_NAME, 'pre' => "Your payout of ₹$amount has been sent.",
     'card' => array_filter(['Amount' => '₹' . $amount, 'Sent to' => h(cupid_payout_short($m)), 'Reference' => $note !== '' ? h($note) : null, 'Your code' => h($m['code'])])]));
}

function mail_cupid_bonus(array $m, int $amount, string $note): void {
  send_mail($m['email'], "🎁 A surprise bonus of ₹$amount for you!", mail_layout('Surprise bonus',
    '<p style="margin:0">Thank you for spreading the love, ' . h(explode(' ', $m['name'])[0]) . '! As a little thank-you, we have added a <b>surprise bonus of ₹' . $amount . '</b> to your Dearest Circle rewards. It will be paid with your next payout on <b>Friday between 8 and 10 pm</b>.</p>',
    'Share your link', SITE . '/?ref=' . rawurlencode($m['code']),
    ['kicker' => CUPID_NAME, 'hero' => 'confetti', 'pre' => "A surprise bonus of ₹$amount, paid this Friday.",
     'card' => array_filter(['Bonus' => '₹' . $amount, 'Why' => $note !== '' ? h($note) : null, 'Paid' => 'With your next Friday payout'])]));
}
