<?php
/* Dearest Wish Week (25 Dec – 1 Jan): ₹99 wish pages, kept apart from regular orders.
   A wish lives in ../private/wishes/<ref>/wish.json (+ its photo). Pages are served at /w/<slug>/ by wish_page.php.
   Status wishes go live the moment they're paid. Secret wishes wait until the team approves them from the owner email. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/lib.php';

const WISH_PRICE = 99;
const WISH_VIDEO = 50;
const WISH_DESIGNS = ['snow', 'fireworks', 'gold', 'midnight', 'aurora', 'candy', 'forest', 'cozy'];
const WISH_GREETINGS = ['Merry Christmas', 'Happy New Year 2027', 'Merry Christmas & Happy New Year', "Season's Greetings"];
const WISH_SECTIONS = ['wishes' => 'Wishes, line by line', 'gift' => 'Tap-to-open gift', 'lantern' => 'Sky lantern', 'photo' => 'A photo moment', 'countdown' => 'Countdown to 2027', 'scratch' => 'Scratch to reveal', 'globe' => 'Shake the snow globe', 'stars' => 'Catch the falling stars'];
const WISH_DESIGN_NAMES = ['snow' => 'Christmas snow', 'fireworks' => 'New Year fireworks', 'gold' => 'Gold & ivory', 'midnight' => 'Midnight sky', 'aurora' => 'Northern lights', 'candy' => 'Candy cane', 'forest' => 'Winter forest', 'cozy' => 'Cozy fireside'];

function wishes_dir(): string { $d = priv_dir() . '/wishes'; if (!is_dir("$d/slugs")) @mkdir("$d/slugs", 0700, true); return $d; }
function wish_path(string $ref): string {
  if (!preg_match('/^W\d{6}-[A-F0-9]{6}$/', $ref)) throw new RuntimeException('Bad wish reference');
  return wishes_dir() . "/$ref";
}
function wish_load(string $ref): ?array { try { $f = wish_path($ref) . '/wish.json'; } catch (RuntimeException $e) { return null; } return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: null) : null; }
function wish_save(array $w): void { $d = wish_path($w['ref']); if (!is_dir($d)) mkdir($d, 0700, true); file_put_contents("$d/wish.json.tmp", json_encode($w, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX); rename("$d/wish.json.tmp", "$d/wish.json"); }
function wish_lock(string $ref, callable $fn) { $h = fopen(wish_path($ref) . '/.lock', 'c'); flock($h, LOCK_EX); try { return $fn(); } finally { flock($h, LOCK_UN); fclose($h); } }
function wish_by_slug(string $slug): ?array {
  if (!preg_match('/^[a-z0-9-]{3,70}$/', $slug)) return null;
  $f = wishes_dir() . "/slugs/$slug"; if (!is_file($f)) return null;
  return wish_load(trim((string)file_get_contents($f)));
}
function wish_find_by_rzp(string $rzpOrderId): ?array {
  foreach (glob(wishes_dir() . '/W*/wish.json') ?: [] as $f) { $w = json_decode((string)file_get_contents($f), true) ?: []; if (($w['rzp_order_id'] ?? '') === $rzpOrderId) return $w; }
  return null;
}
function wish_url(array $w): string { return SITE . '/w/' . $w['slug'] . '/'; }
function wish_key(string $ref, string $what): string { return substr(hash_hmac('sha256', "wish|$what|$ref", (string)cfg('rzp_key_secret', 'x') . (string)cfg('cron_key', 'y')), 0, 20); }
function wish_review_url(array $w): string { return SITE . '/api/wish.php?action=review&ref=' . rawurlencode($w['ref']) . '&k=' . wish_key($w['ref'], 'review'); }
function wish_new_ref(): string { return 'W' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); }
function wish_claim_slug(string $base, string $ref, bool $random): string {
  $base = trim(substr(slugify($base), 0, 50), '-') ?: 'wish';
  for ($i = 0; $i < 50; $i++) {
    $s = ($random || $i > 0) ? $base . '-' . bin2hex(random_bytes(2)) : $base;
    $f = wishes_dir() . "/slugs/$s";
    $h = @fopen($f, 'x'); if ($h) { fwrite($h, $ref); fclose($h); return $s; }
  }
  throw new RuntimeException('Could not pick a page address');
}
/* What the page itself sees: never the customer's or recipient's contact details. */
function wish_public(array $w): array {
  $d = array_intersect_key($w, array_flip(['door', 'design', 'greeting', 'to', 'from', 'message', 'sections', 'wishes', 'gift', 'lantern', 'scratch', 'globe', 'stars', 'photoCaption']));
  if ($w['door'] === 'secret') $d['from'] = '';
  $d['photo'] = !empty($w['photo']) ? '/w/' . $w['slug'] . '/photo' : '';
  $d['url'] = wish_url($w);
  return $d;
}
function wish_total(array $w): int { return WISH_PRICE + (!empty($w['video']) ? WISH_VIDEO : 0); }

/* ---------- after payment (verify + webhook; safe to call twice) ---------- */
function wish_mark_paid(string $ref, string $rzpOrderId, string $paymentId): array {
  return wish_lock($ref, function () use ($ref, $rzpOrderId, $paymentId) {
    $w = wish_load($ref); if (!$w || ($w['rzp_order_id'] ?? '') !== $rzpOrderId) throw new RuntimeException('Wish not found');
    if ($w['status'] === 'created') {
      $w['paid_at'] = time(); $w['payment_id'] = $paymentId;
      $w['status'] = $w['door'] === 'secret' ? 'review' : 'live';
      wish_save($w);
      after_response(function () use ($ref) { $w = wish_load($ref); if ($w) { wish_mail_customer_paid($w); wish_mail_owner_new($w); } });
    }
    return $w;
  });
}

/* ---------- emails ---------- */
function wish_mail_customer_paid(array $w): void {
  $card = ['Wish' => h($w['greeting']), 'Look' => h(WISH_DESIGN_NAMES[$w['design']] ?? $w['design']), 'Paid' => '₹' . wish_total($w)];
  $vid = !empty($w['video']) ? '<p style="margin:14px 0 0">🎬 Your 20-second status video is being made and will reach this inbox within 4 hours.</p>' : '';
  if ($w['door'] === 'secret') {
    send_mail($w['email'], 'Your secret wish is with us 🤫', mail_layout('Thank you, ' . first_name($w['name']) . '!',
      '<p style="margin:0">Our team will read your wish and send it to <b>' . h($w['to']) . '</b> within 4 hours. Your name stays hidden. We\'ll email you the moment it\'s delivered.</p>' . $vid,
      'Preview your wish', wish_url($w), ['kicker' => 'Dearest Wish Week', 'hero' => 'envelope', 'pre' => 'Your secret wish is with our team and will be delivered within 4 hours.', 'card' => ['For' => h($w['to'])] + $card]));
  } else {
    send_mail($w['email'], 'Your wish is live! ✨', mail_layout('Your wish is ready, ' . first_name($w['name']) . '!',
      '<p style="margin:0">Here\'s your wish page. Post the link on your WhatsApp status, or send it to anyone you love.</p>'
      . '<p style="margin:14px 0 0;font-weight:700;word-break:break-all"><a href="' . h(wish_url($w)) . '" style="color:#a3174a">' . h(str_replace('https://', '', wish_url($w))) . '</a></p>' . $vid,
      'Open your wish', wish_url($w), ['kicker' => 'Dearest Wish Week', 'hero' => 'sparkle', 'pre' => 'Your wish page is live. Share it on your WhatsApp status.', 'card' => $card]));
    if (wa_enabled() && $w['phone'] !== '') wa_template($w['phone'], (string)cfg('wa_tpl_ready', 'dearest_page_ready'), [first_name($w['name']), $w['to'] !== '' ? $w['to'] : 'everyone', wish_url($w)], $w['ref']);
  }
}
function wish_mail_owner_new(array $w): void {
  $secret = $w['door'] === 'secret';
  $rows = ['Ref' => h($w['ref']), 'Type' => $secret ? '🤫 Secret wish · needs review' : '📲 Status wish · already live', 'Paid' => '₹' . wish_total($w) . (!empty($w['video']) ? ' (includes video)' : ''),
    'From' => h($w['name']) . '<br>' . h($w['email']) . '<br>' . h($w['phone']), 'Greeting' => h($w['greeting']) . ($w['to'] !== '' ? ' · for ' . h($w['to']) : ''),
    'Sections' => h(implode(', ', array_map(fn($s) => WISH_SECTIONS[$s] ?? $s, $w['sections']))), 'Page' => '<a href="' . h(wish_url($w)) . '">' . h(wish_url($w)) . '</a>'];
  if ($secret) $rows['Send to'] = h(trim(($w['r_email'] ?? '') . ' ' . ($w['r_phone'] ?? '')));
  $extra = implode("\n", array_filter([$w['wishes'] ? "Wishes: " . implode(' · ', $w['wishes']) : '', $w['gift'] ? "Gift: {$w['gift']}" : '', $w['lantern'] ? "Lantern: {$w['lantern']}" : '', ($w['scratch'] ?? '') ? "Scratch card: {$w['scratch']}" : '', ($w['globe'] ?? '') ? "Snow globe: {$w['globe']}" : '', ($w['stars'] ?? '') ? "After the stars: {$w['stars']}" : '', $w['photoCaption'] ? "Photo caption: {$w['photoCaption']}" : '']));
  $todo = [];
  if ($secret) $todo[] = '<b>Read it, then approve or decline.</b> Nothing reaches ' . h($w['to']) . ' until you approve. Promised within 4 hours of payment.';
  if (!empty($w['video'])) $todo[] = '<b>🎬 Make the 20-second status video</b> (1080×1920, under 5 MB) and email it to ' . h($w['email']) . ($secret ? ' and to the recipient' : '') . ' within 4 hours.';
  notify_owner(($secret ? '🤫 Secret wish to review' : '✨ New status wish') . ' · ₹' . wish_total($w) . " ({$w['ref']})", mail_layout($secret ? 'A secret wish needs your review' : 'New status wish',
    ($todo ? '<p style="margin:0 0 6px">' . implode('</p><p style="margin:0 0 6px">', $todo) . '</p>' : '<p style="margin:0">Already live. Nothing to do.</p>'),
    $secret ? 'Review & send' : 'Open the wish', $secret ? wish_review_url($w) : wish_url($w),
    ['owner' => true, 'kicker' => 'Wish Week', 'quote' => $w['message'] . ($extra ? "\n\n$extra" : ''), 'card' => $rows]),
    mb_substr(($secret ? 'Secret wish to review: ' : 'Status wish: ') . $w['message'], 0, 140), $w['ref']);
}
function wish_deliver_secret(array $w): array {
  $sent = [];
  if (!empty($w['r_email'])) {
    $ok = send_mail($w['r_email'], 'Someone made a wish for you ✨', mail_layout(($w['to'] !== '' ? $w['to'] . ', s' : 'S') . 'omeone made a wish for you',
      '<p style="margin:0">Someone who cares about you made this ' . (str_contains($w['greeting'], 'New Year') ? 'New Year' : 'Christmas') . ' wish just for you, and asked us to deliver it. They chose to keep their name a secret. 🤫</p>',
      'Open your wish', wish_url($w), ['kicker' => 'A secret wish', 'hero' => 'envelope', 'pre' => 'Someone who cares about you made a wish for you. Tap to open it.',
        'after' => '<p style="margin:18px 0 0;font-size:13px;color:#6b4a55;text-align:center">Sent by the Dearest team on behalf of someone special. You won\'t get any more emails about this wish.</p>']));
    $sent[] = $ok ? 'email' : 'email FAILED';
  }
  if (!empty($w['r_phone']) && wa_enabled() && ($tpl = (string)cfg('wa_tpl_secret', '')) !== '') {
    $r = wa_template($w['r_phone'], $tpl, [$w['to'] !== '' ? $w['to'] : 'there', wish_url($w)], $w['ref']);
    $sent[] = !empty($r['ok']) ? 'whatsapp' : 'whatsapp FAILED';
  } elseif (!empty($w['r_phone'])) $sent[] = 'whatsapp NOT SET UP';
  send_mail($w['email'], 'Your secret wish has been delivered 💌', mail_layout('Delivered!',
    '<p style="margin:0">Your secret wish for <b>' . h($w['to']) . '</b> is on its way to them now. Your name stayed hidden.</p>',
    'See your wish', wish_url($w), ['kicker' => 'Dearest Wish Week', 'hero' => 'sparkle', 'pre' => 'Your secret wish has been delivered.']));
  return $sent;
}
