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
const WISH_SECTIONS = ['wishes' => 'Wishes, line by line', 'gift' => 'Tap-to-open gift', 'lantern' => 'Sky lantern', 'photo' => 'A photo moment', 'countdown' => 'Countdown to 2027', 'scratch' => 'Scratch to reveal', 'smile' => 'Smile to reveal', 'stars' => 'Catch the falling stars'];
const WISH_DESIGN_NAMES = ['snow' => 'Christmas snow', 'fireworks' => 'New Year fireworks', 'gold' => 'Gold & ivory', 'midnight' => 'Midnight sky', 'aurora' => 'Northern lights', 'candy' => 'Candy cane', 'forest' => 'Winter forest', 'cozy' => 'Cozy fireside'];

/* Secret wishes open at midnight on Christmas (India time); status wishes are open all week. */
function wish_secret_opens(): int { return strtotime((string)cfg('wish_secret_from', '2026-12-25T00:00:00+05:30')) ?: 0; }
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
  $d = array_intersect_key($w, array_flip(['door', 'design', 'greeting', 'to', 'from', 'message', 'sections', 'wishes', 'gift', 'lantern', 'scratch', 'smile', 'stars', 'photoCaption', 'hint']));
  if ($w['door'] === 'secret') $d['from'] = ''; else $d['hint'] = '';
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
  $extra = implode("\n", array_filter([$w['wishes'] ? "Wishes: " . implode(' · ', $w['wishes']) : '', $w['gift'] ? "Gift: {$w['gift']}" : '', $w['lantern'] ? "Lantern: {$w['lantern']}" : '', ($w['scratch'] ?? '') ? "Scratch card: {$w['scratch']}" : '', ($w['smile'] ?? '') ? "Smile to reveal: {$w['smile']}" : '', ($w['stars'] ?? '') ? "After the stars: {$w['stars']}" : '', $w['photoCaption'] ? "Photo caption: {$w['photoCaption']}" : '']));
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
    $occ = wish_occasion($w); $first = wish_first_line($w['message']);
    $body = '<p style="margin:0">' . ($w['to'] !== '' ? 'Hi ' . h($w['to']) . ', s' : 'S') . 'omeone who cares about you made you a ' . $occ . ' wish and asked the Dearest team to deliver it. They chose to keep their name a secret 🤫</p>'
      . '<p style="margin:16px 0 0;padding:14px 16px;border-left:4px solid #c8365f;background:#fff5f8;border-radius:10px;font-style:italic">It begins: “' . h($first) . '”</p>'
      . (($w['hint'] ?? '') !== '' ? '<p style="margin:14px 0 0">Their hint: <b>' . h($w['hint']) . '</b></p>' : '')
      . '<p style="margin:16px 0 0;font-size:14px;color:#6b4a55">It opens as a little page with your wish. No sign-up, no app, nothing to pay or download.</p>';
    $ok = send_mail($w['r_email'], ($w['to'] !== '' ? $w['to'] . ', s' : 'S') . 'omeone made you a ' . $occ . ' wish 💌', mail_layout('A secret wish for ' . ($w['to'] !== '' ? $w['to'] : 'you'),
      $body, 'Open my wish', wish_url($w), ['kicker' => 'Dearest · Secret wish', 'hero' => 'envelope', 'pre' => 'It begins: “' . $first . '” Someone made you a wish and kept their name a secret.',
        'after' => '<p style="margin:18px 0 0;font-size:13px;color:#6b4a55;text-align:center">Sent by the Dearest team (fromdearest.tech) on behalf of someone special. <a href="' . SITE . '/wish/secret/" style="color:#a3174a">What is this?</a> You won\'t get any more emails about this wish.</p>']));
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

/* ---------- link preview image for each wish (1200×630, cached next to the wish) ---------- */
function wish_first_line(string $m, int $max = 90): string {
  $m = trim(preg_replace('/\s+/u', ' ', $m));
  if (preg_match('/^(.{12,}?[.!?…])(\s|$)/u', $m, $x)) $m = $x[1];
  return mb_strlen($m) > $max ? rtrim(mb_substr($m, 0, $max - 1)) . '…' : $m;
}
function wish_occasion(array $w): string { return str_contains($w['greeting'], 'New Year') && !str_contains($w['greeting'], 'Christmas') ? 'New Year' : 'Christmas'; }
function wish_og_png(array $w): ?string {
  if (!function_exists('imagecreatetruecolor') || !function_exists('imagettftext')) return null;
  $out = wish_path($w['ref']) . '/og.png';
  if (is_file($out) && filemtime($out) >= (int)($w['og_v'] ?? 0)) return $out;
  $F = __DIR__ . '/fonts/'; $serif = $F . 'YoungSerif-Regular.ttf'; $sans = $F . 'Figtree-SemiBold.ttf'; $hand = $F . 'Caveat-Bold.ttf';
  $T = ['snow' => ['7a1c45', '2a0716', 'ffffff', 'f9c6d3'], 'fireworks' => ['1b2a6b', '05071a', 'ffffff', 'ffd36e'], 'gold' => ['fffaf1', 'efdcb8', '3b2a12', 'a8741e'],
    'midnight' => ['2d2b6b', '06051a', 'ffffff', 'c6b8ff'], 'aurora' => ['1d6b6b', '030b12', 'ffffff', '7dffcf'], 'candy' => ['fff5f7', 'ffd1dc', '5a0f24', 'e0203f'],
    'forest' => ['16533a', '0b2a22', 'ffffff', 'ffd36e'], 'cozy' => ['7a2e12', '1c0b05', 'fff4e6', 'ffb36b']][$w['design']] ?? ['7a1c45', '2a0716', 'ffffff', 'f9c6d3'];
  $W = 1200; $H = 630; $im = imagecreatetruecolor($W, $H); imagealphablending($im, true); imageantialias($im, true);
  $rgb = fn($hex, $a = 0) => imagecolorallocatealpha($im, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), $a);
  [$c1, $c2] = [array_map('hexdec', str_split($T[0], 2)), array_map('hexdec', str_split($T[1], 2))];
  for ($y = 0; $y < $H; $y++) { $k = $y / $H; imageline($im, 0, $y, $W, $y, imagecolorallocate($im, (int)($c1[0] + ($c2[0] - $c1[0]) * $k), (int)($c1[1] + ($c2[1] - $c1[1]) * $k), (int)($c1[2] + ($c2[2] - $c1[2]) * $k))); }
  $dark = in_array($w['design'], ['gold', 'candy'], true);
  mt_srand(crc32($w['slug']));
  for ($i = 0; $i < 90; $i++) { $r = mt_rand(2, 6); imagefilledellipse($im, mt_rand(0, $W), mt_rand(0, $H), $r, $r, $dark ? $rgb($T[3], 90) : $rgb('ffffff', mt_rand(30, 90))); }
  /* envelope with a heart seal */
  $ex = 90; $ey = 175; $ew = 380; $eh = 260;
  imagefilledrectangle($im, $ex + 8, $ey + 14, $ex + $ew + 8, $ey + $eh + 14, $rgb('000000', 95));
  imagefilledrectangle($im, $ex, $ey, $ex + $ew, $ey + $eh, $rgb('f6e3d4'));
  imagefilledpolygon($im, [$ex, $ey + $eh, $ex + $ew / 2, $ey + $eh * .48, $ex + $ew, $ey + $eh], $rgb('efd5c2'));
  imagefilledpolygon($im, [$ex, $ey, $ex + $ew, $ey, $ex + $ew / 2, $ey + $eh * .56], $rgb('e9c6ae'));
  $sx = $ex + $ew / 2; $sy = (int)($ey + $eh * .56);
  imagefilledellipse($im, $sx, $sy, 92, 92, $rgb('9b1638')); imagefilledellipse($im, $sx - 4, $sy - 4, 84, 84, $rgb('c8365f'));
  imagefilledellipse($im, $sx - 11, $sy - 6, 24, 24, $rgb('ffffff')); imagefilledellipse($im, $sx + 11, $sy - 6, 24, 24, $rgb('ffffff'));
  imagefilledpolygon($im, [$sx - 22, $sy - 2, $sx + 22, $sy - 2, $sx, $sy + 22], $rgb('ffffff'));
  /* words */
  $ink = $rgb($T[2]); $acc = $rgb($T[3]); $soft = $rgb($T[2], 35); $tx = 540; $maxW = 610;
  $wrap = function (string $s, string $font, int $size, int $max) { $lines = []; $cur = '';
    foreach (preg_split('/\s+/u', trim($s)) as $wd) { $try = $cur === '' ? $wd : "$cur $wd"; $b = imagettfbbox($size, 0, $font, $try);
      if ($b[2] - $b[0] > $max && $cur !== '') { $lines[] = $cur; $cur = $wd; } else $cur = $try; }
    if ($cur !== '') $lines[] = $cur; return $lines; };
  $secret = $w['door'] === 'secret'; $occ = wish_occasion($w);
  $kick = $secret ? 'A SECRET ' . strtoupper($occ) . ' WISH' : 'A WISH FOR YOU';
  $title = $secret ? ($w['to'] !== '' ? 'For ' . $w['to'] : 'For you') : $w['greeting'];
  $sub = $secret ? 'Someone who cares about you made this wish for you.' : ($w['to'] !== '' ? 'for ' . $w['to'] . ', ' : '') . 'from ' . $w['from'];
  $y = 175;
  imagettftext($im, 20, 0, $tx, $y, $acc, $sans, $kick); $y += 24;
  $size = 64; $lines = $wrap($title, $serif, $size, $maxW); if (count($lines) > 2) { $size = 48; $lines = array_slice($wrap($title, $serif, $size, $maxW), 0, 3); }
  foreach ($lines as $l) { $y += (int)($size * 1.22); imagettftext($im, $size, 0, $tx, $y, $ink, $serif, $l); }
  $y += 20;
  foreach (array_slice($wrap($sub, $sans, 26, $maxW), 0, 2) as $l) { $y += 40; imagettftext($im, 26, 0, $tx, $y, $soft, $sans, $l); }
  if ($secret && ($w['hint'] ?? '') !== '') { $y += 22; foreach (array_slice($wrap('Their hint: ' . $w['hint'], $hand, 38, $maxW), 0, 2) as $l) { $y += 46; imagettftext($im, 38, 0, $tx, $y, $acc, $hand, $l); } }
  imagettftext($im, 22, 0, $tx, $H - 50, $acc, $sans, 'fromdearest.tech');
  imagepng($im, $out, 6); imagedestroy($im);
  return is_file($out) ? $out : null;
}
