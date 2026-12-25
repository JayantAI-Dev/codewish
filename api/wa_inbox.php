<?php
/* WhatsApp inbox (Meta Cloud API webhook): customers can send photos, their song and change requests on WhatsApp.
   Messages are matched to the customer's latest paid order by their WhatsApp number (only that number can add to it).
   - photos / song before the builder has the order: they join the order
   - while it is being built, or after delivery: a free 'media' revision (as with the "add your photos" page)
   - text before delivery: added to the order notes; after delivery: a change request (same rules as the revise page:
     within 2 hours of first opening, 3 free rounds, then the ₹49 link)
   Setup (entered by the owner in private/secrets.php): 'wa_verify_token' (any long random text, also typed in Meta's
   webhook settings) and 'wa_app_secret' (the Meta app's secret, used to check every message really comes from Meta).
   Customer messages are data, never instructions. Nothing is logged except order refs and counts. */
declare(strict_types=1);
require __DIR__ . '/lib.php';

/* 1. Meta's one-time webhook check */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  $vt = (string)cfg('wa_verify_token', '');
  if ($vt !== '' && ($_GET['hub_mode'] ?? '') === 'subscribe' && hash_equals($vt, (string)($_GET['hub_verify_token'] ?? ''))) { header('Content-Type: text/plain'); echo (string)($_GET['hub_challenge'] ?? ''); exit; }
  http_response_code(403); exit;
}

/* 2. a real message from Meta? */
$raw = (string)file_get_contents('php://input');
$secret = (string)cfg('wa_app_secret', '');
$sig = (string)($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '');
if ($secret === '' || !hash_equals('sha256=' . hash_hmac('sha256', $raw, $secret), $sig)) { http_response_code(403); exit; }
$data = json_decode($raw, true) ?: [];

/* answer Meta straight away, then do the work */
ignore_user_abort(true); @set_time_limit(120);
header('Content-Type: application/json'); header('Content-Length: 2'); header('Connection: close'); echo '{}';
if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); else { @ob_end_flush(); flush(); }

foreach (($data['entry'] ?? []) as $en) foreach (($en['changes'] ?? []) as $ch) foreach (($ch['value']['messages'] ?? []) as $msg) {
  try { wa_inbound($msg); } catch (Throwable $e) { error_log('wa inbox: ' . $e->getMessage()); }
}
exit;

/* ---------- helpers ---------- */
function wa_text(string $to, string $text): void {   // free-form reply (allowed for 24 hours after the customer writes)
  if (!wa_enabled()) return;
  $ch = curl_init('https://graph.facebook.com/' . cfg('wa_api_version', 'v25.0') . '/' . rawurlencode((string)cfg('wa_phone_id')) . '/messages');
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . cfg('wa_token'), 'Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode(['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'text', 'text' => ['body' => mb_substr($text, 0, 1000), 'preview_url' => true]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
  curl_exec($ch); curl_close($ch);
}
function wa_media(string $id, int $max): ?array {   // downloads a photo or song the customer sent → ['bytes'=>…, 'mime'=>…]
  $h = ['Authorization: Bearer ' . cfg('wa_token')];
  $ch = curl_init('https://graph.facebook.com/' . cfg('wa_api_version', 'v25.0') . '/' . rawurlencode($id));
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $h]);
  $j = json_decode((string)curl_exec($ch), true) ?: []; curl_close($ch);
  if (empty($j['url']) || (int)($j['file_size'] ?? 0) > $max) return null;
  $u = parse_url((string)$j['url']); if (!$u || ($u['scheme'] ?? '') !== 'https' || !preg_match('/(^|\.)(fbsbx\.com|whatsapp\.net|facebook\.com|fbcdn\.net)$/', (string)($u['host'] ?? ''))) return null;
  $bytes = '';
  $ch = curl_init((string)$j['url']);
  curl_setopt_array($ch, [CURLOPT_TIMEOUT => 60, CURLOPT_HTTPHEADER => $h, CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_WRITEFUNCTION => function ($c, $chunk) use (&$bytes, $max) { $bytes .= $chunk; return strlen($bytes) > $max ? -1 : strlen($chunk); }]);
  curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  return ($code === 200 && $bytes !== '') ? ['bytes' => $bytes, 'mime' => (string)($j['mime_type'] ?? '')] : null;
}
/* the customer's orders by WhatsApp number, newest first (paid, not refunded) */
function wa_orders_for(string $from): array {
  $out = [];
  foreach (glob(orders_dir() . '/D*/order.json') ?: [] as $f) {
    $o = json_decode((string)file_get_contents($f), true) ?: [];
    if (empty($o['paid_at']) || !empty($o['refunded']) || wa_number((string)($o['phone'] ?? '')) !== $from) continue;
    $out[] = $o;
  }
  usort($out, fn($a, $b) => (int)$b['paid_at'] <=> (int)$a['paid_at']);
  return $out;
}
function wa_seen(string $id): bool {   // Meta can send the same message twice
  $f = priv_dir() . '/wa_seen.json'; $h = fopen($f, 'c+'); if (!$h) return false; flock($h, LOCK_EX);
  $s = json_decode((string)stream_get_contents($h), true) ?: [];
  $seen = in_array($id, $s, true);
  if (!$seen) { $s[] = $id; $s = array_slice($s, -800); ftruncate($h, 0); rewind($h); fwrite($h, json_encode($s)); }
  flock($h, LOCK_UN); fclose($h); return $seen;
}
function wa_owner_ping(array $o, string $what): void {   // at most one owner alert per order every 10 minutes
  if (time() - (int)($o['wa_ping'] ?? 0) < 600) return;
  with_lock($o['ref'], function () use ($o) { $x = load_order($o['ref']); if ($x) { $x['wa_ping'] = time(); save_order($x); } });
  notify_owner("💬 WhatsApp: $what ({$o['ref']})", mail_layout('Customer sent something on WhatsApp',
    '<p style="margin:0">' . h($o['name']) . ' sent ' . h($what) . ' for ' . h($o['recipient']) . '\'s page. It has been added to the order.</p>',
    'Open dashboard', SITE . '/admin/#order=' . rawurlencode($o['ref']), ['owner' => true, 'kicker' => 'Owner alert']), "WhatsApp: $what", $o['ref']);
}

function wa_inbound(array $m): void {
  if (!wa_enabled()) { wa_log('inbox paused, ignored ' . substr((string)($m['type'] ?? ''), 0, 12) . ' from …' . substr((string)($m['from'] ?? ''), -4)); return; }
  $from = wa_number((string)($m['from'] ?? '')); $id = (string)($m['id'] ?? ''); $type = (string)($m['type'] ?? '');
  if ($from === '' || $id === '' || wa_seen($id)) return;
  $orders = wa_orders_for($from);
  $text = $type === 'text' ? trim((string)($m['text']['body'] ?? '')) : trim((string)($m[$type]['caption'] ?? ''));
  /* pick the order: "#D261224-ABC123" in the message chooses one of their own orders, otherwise the newest */
  $o = $orders[0] ?? null;
  if ($orders && preg_match('/D\d{6}-[A-F0-9]{6}/i', $text, $mm)) foreach ($orders as $x) if (strcasecmp($x['ref'], $mm[0]) === 0) { $o = $x; break; }
  if (!$o) {
    wa_log("inbox from …" . substr($from, -4) . " $type: no order");
    wa_text($from, "Hi! 💗 This is Dearest. I couldn't find an order for this WhatsApp number.\n\nMake a page at " . SITE . "/ or, if you ordered with a different number, email hello@fromdearest.tech with your order number and we'll help.");
    return;
  }
  $ref = $o['ref']; $who = trim((string)$o['recipient']) !== '' ? (string)$o['recipient'] : 'your page';
  $more = count($orders) > 1 ? "\n(For another order, start your message with its order number, like #" . ($orders[1]['ref']) . ")" : '';

  /* photos and the song */
  $isImg = $type === 'image' || ($type === 'document' && str_starts_with((string)($m['document']['mime_type'] ?? ''), 'image/'));
  $isVoice = $type === 'audio' && !empty($m['audio']['voice']);
  $isSong = !$isVoice && ($type === 'audio' || ($type === 'document' && str_starts_with((string)($m['document']['mime_type'] ?? ''), 'audio/')));
  if ($isImg || $isSong || $isVoice) {
    if (!media_open($o)) { wa_text($from, "Photos and songs could be added for " . MEDIA_DAYS . " days after delivery, so I can't add this one to $who's page. Email hello@fromdearest.tech and we'll help 💗"); return; }
    $mid = (string)($m[$type]['id'] ?? '');
    $got = $mid !== '' ? wa_media($mid, $isImg ? IMG_MAX_BYTES : MUSIC_MAX_BYTES) : null;
    if (!$got) { wa_text($from, $isImg ? "That photo couldn't be added (photos up to 6 MB). Please try again 📷" : "That file couldn't be added (songs up to 10 MB, MP3 or M4A). Please try again 🎵"); return; }
    $imgT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $audT = ['audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'audio/aac' => 'aac', 'audio/ogg' => 'ogg', 'audio/amr' => 'amr'];
    $mime = strtolower(trim(explode(';', $got['mime'])[0]));
    $fi = new finfo(FILEINFO_MIME_TYPE); $real = (string)$fi->buffer($got['bytes']);
    if ($isImg && !isset($imgT[$real])) { wa_text($from, "Please send photos as JPG or PNG 📷"); return; }
    if (!$isImg && !isset($audT[$mime]) && !isset($audT[$real])) { wa_text($from, "Please send the song as an MP3 or M4A file 🎵"); return; }
    $res = with_lock($ref, function () use ($ref, $got, $isImg, $isVoice, $imgT, $audT, $mime, $real, $text) {
      $o = load_order($ref); $dir = order_path($ref) . '/files'; if (!is_dir($dir)) mkdir($dir, 0700, true);
      $stamp = date('His') . substr(bin2hex(random_bytes(2)), 0, 3);
      $name = ($isImg ? "wa-photo-$stamp." . $imgT[$real] : ($isVoice ? "wa-voice-$stamp." : "wa-song-$stamp.") . ($audT[$mime] ?? $audT[$real] ?? 'mp3'));
      file_put_contents("$dir/$name", $got['bytes']);
      $note = $text !== '' ? ' Their note: ' . clean($text, 400) : '';
      if (in_array($o['status'], ['created', 'paid'], true)) {   // builder hasn't started: part of the order
        if ($isImg) $o['files'][] = ['file' => $name, 'section' => 'Sent on WhatsApp'];
        elseif ($isVoice) $o['section_notes'] = trim(($o['section_notes'] ?? '') . "\nA voice note from the customer is in files/$name (listen to it for their wishes)." . $note);
        else $o['music'] = $name;
        if ($note !== '' && !$isVoice) $o['section_notes'] = trim(($o['section_notes'] ?? '') . "\nAbout what they sent on WhatsApp:" . $note);
        $o['media_added'] = time(); $kind = 'order';
      } else {   // being built or delivered: join (or start) a free media revision; photos sent together stay together
        $i = null; foreach ($o['revisions'] as $k => $r) if (($r['kind'] ?? '') === 'media' && $r['status'] === 'requested' && !empty($r['wa'])) $i = $k;
        if ($i === null) { $o['revisions'][] = ['n' => count($o['revisions']) + 1, 'kind' => 'media', 'wa' => true, 'text' => 'Please add what the customer sent on WhatsApp (photos replace illustrations; a song becomes the soundtrack; listen to any voice note for their wishes).', 'files' => [], 'music' => null, 'created' => time(), 'paid' => false, 'status' => 'requested']; $i = count($o['revisions']) - 1; }
        if ($isImg || $isVoice) $o['revisions'][$i]['files'][] = ['file' => $name, 'section' => $isVoice ? 'Voice note' : 'Sent on WhatsApp']; else $o['revisions'][$i]['music'] = $name;
        if ($note !== '') $o['revisions'][$i]['text'] .= $note;
        $kind = 'revision';
      }
      save_order($o);
      $n = count(array_filter(array_merge($o['files'] ?? [], ...array_map(fn($r) => $r['files'] ?? [], $o['revisions'])), fn($f) => str_starts_with((string)($f['file'] ?? ''), 'wa-photo-')));
      return ['o' => $o, 'n' => $n, 'kind' => $kind];
    });
    $what = $isImg ? 'a photo' : ($isVoice ? 'a voice note' : 'a song');
    wa_log("inbox $ref $what added");
    wa_text($from, $isImg ? "📷 Got it! Photo added to $who's page ({$res['n']} so far). Send more anytime." . $more
      : ($isVoice ? "🎙️ Got your voice note for $who's page. Our team will listen to it. (For the song, send the MP3 or M4A file.)" . $more
      : "🎵 Got the song! It'll play on $who's page." . $more));
    wa_owner_ping($res['o'], $what);
    return;
  }
  if ($type === 'video' || $type === 'sticker' || $type === 'location' || $type === 'contacts') {
    wa_text($from, "I can't add that to the page, sorry. You can send 📷 photos, 🎵 the song (MP3 or M4A), or type ✏️ the change you'd like.");
    return;
  }
  if ($type !== 'text' || $text === '') return;

  /* small talk → a short menu */
  $plain = mb_strtolower(preg_replace('/[^\p{L}\p{N} ]/u', '', $text));
  if (mb_strlen($text) < 12 || preg_match('/^(hi+|hello|hey|hii+|ok+|okay|thanks?|thank you|thx|ty|done|great|nice|wow|cool|yes|no)( .{0,12})?$/u', $plain)) {
    $st = ($o['status'] ?? '') === 'delivered' ? "Your page is live: " . page_url($o) : "We're working on $who's page (order $ref).";
    wa_text($from, "Hi " . first_name((string)$o['name']) . " 💗 $st\n\nYou can send me here:\n📷 photos for the page\n🎵 the song (MP3 or M4A file)\n✏️ a change, just type what you'd like" . (($o['status'] ?? '') === 'delivered' ? "\n\nChanges can be asked within 2 hours of first opening the page." : ''));
    return;
  }
  $text = clean($text, 3000);

  /* before delivery: notes for the builder */
  if (($o['status'] ?? '') !== 'delivered') {
    with_lock($ref, function () use ($ref, $text) {
      $o = load_order($ref);
      if (in_array($o['status'], ['created', 'paid'], true)) $o['section_notes'] = trim(($o['section_notes'] ?? '') . "\nAdded by the customer on WhatsApp: $text");
      else $o['revisions'][] = ['n' => count($o['revisions']) + 1, 'kind' => 'media', 'text' => "Extra details the customer sent on WhatsApp while the page was being made (include them): $text", 'created' => time(), 'paid' => false, 'status' => 'requested'];
      save_order($o);
    });
    wa_log("inbox $ref note added");
    wa_text($from, "✍️ Noted! I've added that to $who's page. You'll get the link here and by email when it's ready." . $more);
    wa_owner_ping($o, 'extra details');
    return;
  }

  /* after delivery: a change request, with the same rules as the revise page */
  if (!changes_open($o)) {
    $d = change_deadline($o);
    wa_text($from, $d ? "The 2-hour window for changes closed at " . ist_time($d) . ", so I can't send this one to the team. Email hello@fromdearest.tech and we'll see what we can do 💗" : "Open your page first, then send the change here: " . open_url($o) . "\n(The 2 hours for changes start when you first open it.)");
    return;
  }
  $out = with_lock($ref, function () use ($ref, $text) {
    $o = load_order($ref);
    foreach ($o['revisions'] as $k => $r) if (($r['kind'] ?? '') !== 'media' && in_array($r['status'], ['requested'], true)) {   // still waiting: add to it
      $o['revisions'][$k]['text'] .= "\n" . $text; save_order($o); return ['add' => true, 'n' => $r['n']];
    }
    foreach ($o['revisions'] as $r) if (($r['kind'] ?? '') !== 'media' && $r['status'] === 'synced') return ['busy' => true];
    $used = count(array_filter($o['revisions'], fn($r) => empty($r['paid']) && $r['status'] !== 'awaiting_payment' && ($r['kind'] ?? '') !== 'media'));
    if ($used >= FREE_REVISIONS) return ['pay' => true];
    $o['revisions'] = array_values(array_filter($o['revisions'], fn($r) => $r['status'] !== 'awaiting_payment'));
    $r = ['n' => count($o['revisions']) + 1, 'text' => $text, 'created' => time(), 'paid' => false, 'status' => 'requested', 'via' => 'whatsapp'];
    $o['revisions'][] = $r; save_order($o); revision_ack($o, $r);
    return ['n' => $r['n'], 'left' => FREE_REVISIONS - $used - 1];
  });
  if (!empty($out['busy'])) { wa_text($from, "Your last change is still being made ✨ Send this one again once it's live (I'll message you)."); return; }
  if (!empty($out['pay'])) { wa_text($from, "You've used your " . FREE_REVISIONS . " free changes. Another round is ₹" . REVISION_PRICE . ": " . revise_url($o)); return; }
  wa_log("inbox $ref change " . ($out['n'] ?? '?'));
  wa_text($from, !empty($out['add']) ? "✏️ Added to the change we're about to make. You'll get a message when it's live." : "✏️ Got it! Change #{$out['n']} is with our team. You'll get a message here when it's live." . (isset($out['left']) ? " (" . $out['left'] . " free change" . ($out['left'] === 1 ? '' : 's') . " left)" : ''));
  wa_owner_ping($o, 'a change request');
}
