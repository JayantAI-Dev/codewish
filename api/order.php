<?php
/* Step 1 of checkout: validate the brief and uploads, store them privately, create a Razorpay order. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST', 405);
if (!cfg('rzp_key_id')) fail('Payments are not set up yet. Please try again soon.', 503);

$p = fn(string $k, int $max = 200) => clean((string)($_POST[$k] ?? ''), $max);

/* bots: a hidden field real people never see, and a form filled in impossibly fast */
if (trim((string)($_POST['website'] ?? '')) !== '' || (isset($_POST['elapsed']) && (int)$_POST['elapsed'] < 2500)) fail('Something went wrong. Please refresh the page and try again.');
rate_limit('order', 8, 3600, 'Too many orders from this connection. Please wait a while and try again, or email hello@fromdearest.tech.');

$name = $p('name', 80); $email = strtolower($p('email', 120)); $phone = $p('phone', 30);
$occasion = $p('occasion', 60); $occOther = $p('occasion_other', 120);
$recipient = $p('recipient', 80); $needed = $p('needed_by', 20); $vibe = $p('vibe', 40);
$story = $p('story', 6000); $slugIn = $p('slug', 60);
$refSource = $p('ref_source', 40); $refDetail = $p('ref_detail', 60); $landing = $p('landing', 120);
$sections = json_decode((string)($_POST['sections'] ?? '[]'), true);
$inspoNote = $p('inspo_note', 1500); $inspo = [];
foreach (['inspo_1', 'inspo_2', 'inspo_3', 'inspo_4'] as $k) {
  $u = $p($k, 300); if ($u === '') continue;
  if (!preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
  $host = strtolower((string)parse_url($u, PHP_URL_HOST));
  if (!filter_var($u, FILTER_VALIDATE_URL) || !preg_match('/^([a-z0-9-]+\.)+[a-z]{2,}$/', $host) || preg_match('/(^|\.)(localhost|local|internal)$/', $host))
    fail('Please check the inspiration link. It should look like https://example.com');
  $inspo[] = $u;
}
$inspo = array_values(array_unique($inspo));
$wedding = null;
if ($occasion === WEDDING) {
  $w1 = $p('w_name1', 40); $w2 = $p('w_name2', 40);
  if (mb_strlen($w1) < 2 || mb_strlen($w2) < 2) fail("Please add both names for the wedding invite.");
  $evIn = json_decode((string)($_POST['w_events'] ?? '[]'), true); $events = [];
  foreach (is_array($evIn) ? array_slice($evIn, 0, 8) : [] as $e) {
    if (!is_array($e)) continue;
    $nm = clean((string)($e['name'] ?? ''), 40); $dt = clean((string)($e['date'] ?? ''), 10); $tm = clean((string)($e['time'] ?? ''), 5);
    $venue = clean((string)($e['venue'] ?? ''), 200); $map = clean((string)($e['map'] ?? ''), 300);
    if ($nm === '' && $venue === '' && $dt === '') continue;
    $d = DateTime::createFromFormat('!Y-m-d', $dt);
    if ($nm === '' || !$d || $d->format('Y-m-d') !== $dt) fail('Please add the name and date for each wedding function.');
    if ($tm !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $tm)) $tm = '';
    if (mb_strlen($venue) < 3) fail("Please add the venue for $nm.");
    if ($map !== '') {
      if (!preg_match('~^https?://~i', $map)) $map = 'https://' . $map;
      if (!filter_var($map, FILTER_VALIDATE_URL) || !preg_match('/^([a-z0-9-]+\.)+[a-z]{2,}$/', strtolower((string)parse_url($map, PHP_URL_HOST)))) fail("Please check the map link for $nm.");
    }
    $events[] = ['name' => $nm, 'date' => $dt, 'time' => $tm, 'venue' => $venue, 'map' => $map];
  }
  if (!$events) fail('Please add at least one wedding function with its date and venue.');
  usort($events, fn($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
  $rsvp = preg_replace('/[^\d+]/', '', $p('w_rsvp', 20)); if ($rsvp !== '' && (strlen(preg_replace('/\D/', '', $rsvp)) < 10)) fail('Please check the RSVP WhatsApp number.');
  $lang = $p('w_lang', 40); $dress = $p('w_dress', 120); $hosts = $p('w_hosts', 200);
  $look = in_array($p('w_look', 20), ['photos', 'illustration', 'motifs'], true) ? $p('w_look', 20) : 'photos'; $lookNote = $p('w_look_note', 2000);
  $wedding = ['names' => [$w1, $w2], 'hosts' => $hosts, 'events' => $events, 'rsvp' => $rsvp ?: preg_replace('/[^\d+]/', '', $phone), 'language' => $lang ?: 'English', 'dress_code' => $dress, 'look' => $look, 'look_note' => $lookNote, 'video' => $p('w_video', 2) === '1'];
  $recipient = "$w1 & $w2";
}
$mWhen = $p('music_when', 40); $mAfter = $p('music_after', 60); $mNote = $p('music_note', 200);
if ($mWhen !== '' && !in_array($mWhen, MUSIC_WHEN, true)) $mWhen = 'You decide';
if (!in_array($mWhen, ['After a game or reveal', 'When a section appears'], true) || !in_array($mAfter, $sections, true)) $mAfter = '';
if (in_array($mWhen, ['After a game or reveal', 'When a section appears'], true) && $mAfter === '') $mWhen = 'You decide';

if (mb_strlen($name) < 2 || !preg_match('/\p{L}/u', $name)) fail('Please add your name.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i', $email)) fail('Please add a valid email. Your website link is sent there.');
$digits = preg_replace('/\D/', '', $phone);
if (!preg_match('/^\+?[0-9\-\s()]{10,20}$/', $phone) || strlen($digits) < 10 || strlen($digits) > 15) fail('Please add a valid phone number.');
if (!in_array($occasion, OCCASIONS, true)) fail('Please choose the occasion.');
if ($occasion === 'Something else' && mb_strlen($occOther) < 2) fail('Please tell us the occasion.');
if ($occasion === 'Congratulations' && mb_strlen($occOther) < 2) fail('Please tell us what you are celebrating.');
if ($occasion !== WEDDING && mb_strlen($recipient) < 2) fail('Please tell us who the page is for.');
$d = DateTime::createFromFormat('!Y-m-d', $needed);
if (!$d || $d->format('Y-m-d') !== $needed || $needed < date('Y-m-d', time() - 86400) || $needed > date('Y-m-d', time() + 400 * 86400)) fail('Please choose the date you need it by.');
if (!in_array($vibe, VIBES, true)) $vibe = 'Surprise me';
if (mb_strlen($story) < 20) fail('Please share a little more of your story (at least a couple of lines).');
if ($refSource !== '' && !in_array($refSource, REF_SOURCES, true)) $refSource = 'Other';
if (!is_array($sections)) $sections = [];
$sections = array_values(array_unique(array_filter($sections, fn($s) => is_string($s) && in_array($s, SECTIONS, true))));
if (!$sections) fail('Please pick at least one section.');
$secOther = in_array('Something else', $sections, true) ? $p('section_other', 400) : '';
if (in_array('Something else', $sections, true) && mb_strlen($secOther) < 5) fail('Please tell us a little about the section you have in mind.');
if (($_POST['agree'] ?? '') !== '1') fail('Please tick the box to confirm the price and revision policy.');

/* page address */
if ($slugIn !== '') {
  $slug = slugify($slugIn);
  if (strlen($slug) < 3) fail('That page address is too short. Use at least 3 letters or numbers.');
  if (slug_taken($slug)) fail("fromdearest.tech/$slug is already taken. Please try another address.");
} else {
  $short = ['Birthday surprise'=>'birthday','Proposal'=>'proposal','Anniversary'=>'anniversary','Best friend'=>'bestie','Apology'=>'sorry','Farewell & thank you'=>'thank-you','Wedding invite'=>'wedding','Congratulations'=>'congrats','Something else'=>''][$occasion];
  if ($occasion === WEDDING) { $slug = free_slug($wedding['names'][0] . ' weds ' . $wedding['names'][1]); } else {
  $first = explode(' ', preg_replace('/^(my|our)\s+(best\s+friend|friend|love|wife|husband|girlfriend|boyfriend|mom|dad|sister|brother)[,\s]*/i', '', $recipient))[0] ?? $recipient;
  $slug = free_slug(trim(($first ?: $recipient) . ' ' . $short)); }
}

/* uploads */
$ref = new_ref(); $dir = order_path($ref); mkdir("$dir/files", 0700, true);
$fi = new finfo(FILEINFO_MIME_TYPE);
$saved = []; $music = null;
$take = function (string $field, array $types, int $max, string $base) use ($fi, $dir, $ref) {
  $f = $_FILES[$field] ?? null;
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
  if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new RuntimeException('One of the files is too large. Please choose a smaller one.');
  if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('One of the files could not be uploaded. Please try again.');
  if ($f['size'] > $max) throw new RuntimeException('One of the files is too large.');
  $mime = $fi->file($f['tmp_name']);
  if (!isset($types[$mime])) throw new RuntimeException('Please upload photos and screenshots as JPG, PNG or WebP, screen recordings as MP4 or MOV, and music as MP3 or M4A.');
  $name = $base . '.' . $types[$mime];
  if (!move_uploaded_file($f['tmp_name'], "$dir/files/$name")) throw new RuntimeException('Upload failed. Please try again.');
  return $name;
};
$imgT = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
$audT = ['audio/mpeg'=>'mp3','audio/mp3'=>'mp3','audio/mp4'=>'m4a','audio/x-m4a'=>'m4a','audio/aac'=>'aac','video/mp4'=>'m4a'];
try {
  foreach ($sections as $s) {
    $i = array_search($s, SECTIONS, true);
    if ($s === GALLERY) {
      for ($g = 0; $g < GALLERY_MAX; $g++) if ($n = $take("gallery_$g", $imgT, IMG_MAX_BYTES, 'gallery-' . ($g + 1))) $saved[] = ['file' => $n, 'section' => $s];
    } elseif ($n = $take("img_$i", $imgT, IMG_MAX_BYTES, slugify($s))) $saved[] = ['file' => $n, 'section' => $s];
  }
  if ($occasion === WEDDING) for ($c = 0; $c < 6; $c++) if ($n = $take("couple_$c", $imgT, IMG_MAX_BYTES, 'couple-' . ($c + 1))) $saved[] = ['file' => $n, 'section' => 'Couple photos'];
  $music = $take('music', $audT, MUSIC_MAX_BYTES, 'song');
  $inspoFile = $take('inspo_img', $imgT, IMG_MAX_BYTES, 'inspiration-screenshot');
  $refs = []; $vidT = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm', 'video/x-m4v' => 'mp4'];
  for ($r = 0; $r < REF_MAX; $r++) {
    $f = $_FILES["ref_$r"] ?? null; if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
    $isVid = isset($vidT[$fi->file($f['tmp_name']) ?: '']);
    if ($n = $take("ref_$r", $isVid ? $vidT : $imgT, $isVid ? REF_VIDEO_MAX_BYTES : IMG_MAX_BYTES, 'design-reference-' . ($r + 1))) $refs[] = $n;
  }
} catch (RuntimeException $e) {
  array_map('unlink', glob("$dir/files/*") ?: []); @rmdir("$dir/files"); @rmdir($dir);
  fail($e->getMessage());
}

$launch = launch_left() > 0;
$videoAddon = ($wedding['video'] ?? false) ? VIDEO_ADDON : 0;
/* 🎁 countdown add-on: one surprise unlocks each day, the last day is the big day */
$countdown = null;
if ($occasion !== WEDDING && ($cdN = (int)($_POST['countdown_days'] ?? 0)) > 0) {
  $cdEnd = (string)($_POST['countdown_end'] ?? '');
  if ($cdN < COUNTDOWN_MIN || $cdN > COUNTDOWN_MAX) fail('Please choose between ' . COUNTDOWN_MIN . ' and ' . COUNTDOWN_MAX . ' countdown days.');
  $tz = new DateTimeZone('Asia/Kolkata'); $endD = DateTime::createFromFormat('!Y-m-d', $cdEnd, $tz);
  if (!$endD || $endD->format('Y-m-d') !== $cdEnd) fail('Please pick the big day for your countdown.');
  $startD = (clone $endD)->modify('-' . ($cdN - 1) . ' days'); $tomorrow = (new DateTime('tomorrow', $tz));
  if ($startD < $tomorrow) fail('Your countdown would need to start before tomorrow. Pick a later big day, or fewer days.');
  if ($endD > (new DateTime('today', $tz))->modify('+365 days')) fail('Please pick a big day within the next year.');
  $countdown = ['days' => $cdN, 'start' => $startD->format('Y-m-d'), 'end' => $cdEnd, 'price' => COUNTDOWN_DAY * ($cdN - 1)];
  if ($needed > $countdown['start'] || $needed === '') $needed = $countdown['start'];
}
$videoAddon += $countdown['price'] ?? 0;
/* 🔒 PIN lock (free): the page is encrypted with a PIN the customer picks */
$pin = null; $pinCode = trim((string)($_POST['pin_code'] ?? ''));
if ($pinCode !== '') { if (!preg_match('/^\d{4,6}$/', $pinCode)) fail('Please choose a PIN of 4 to 6 digits.'); $pin = ['code' => $pinCode, 'hint' => $p('pin_hint', 60)]; }
$amount = price_for(count($sections), $occasion, $launch) + $videoAddon;
$listPrice = price_for(count($sections), $occasion, false) + $videoAddon;
/* Dearest Circle: a member code typed (or filled in from their link) earns that member 10% once the page is delivered. Own code = no reward. */
$cm = cupid_match($refDetail);
$cupid = $cm ? ['code' => $cm['code'], 'rate' => CUPID_RATE, 'self' => strcasecmp($cm['email'], $email) === 0] : null;
/* a draft the customer made on /create/ (plain text only; the builder starts from it) */
$aiDraft = null; $adRaw = (string)($_POST['ai_draft'] ?? '');
if ($adRaw !== '' && strlen($adRaw) < 30000) { $ad = json_decode($adRaw, true); if (is_array($ad)) { array_walk_recursive($ad, function (&$v) { if (is_string($v)) $v = clean($v, 900); elseif (!is_int($v) && !is_bool($v) && $v !== null) $v = null; }); $aiDraft = $ad; } }
/* a page designed by the AI designer on /create/: copy the chosen version into this order for the builder */
$aiDesign = null; $adz = json_decode((string)($_POST['ai_design'] ?? ''), true);
if (is_array($adz) && preg_match('/^[a-f0-9]{24}$/', (string)($adz['id'] ?? ''))) {
  $ddir = priv_dir() . '/designs/' . $adz['id']; $dm = is_file("$ddir/meta.json") ? (json_decode((string)file_get_contents("$ddir/meta.json"), true) ?: []) : [];
  $dv = max(1, (int)($adz['v'] ?? 0));
  if ($dm && is_file("$ddir/v$dv.html") && copy("$ddir/v$dv.html", "$dir/files/design.html")) {
    $dphotos = []; $pf = glob("$ddir/photos/p*.jpg") ?: []; natsort($pf);
    foreach (array_values($pf) as $k => $pp) { $nm = 'design-photo-' . ($k + 1) . '.jpg'; if (copy($pp, "$dir/files/$nm")) $dphotos[] = $nm; }
    $drefs = []; $rf = glob("$ddir/refs/r*.jpg") ?: []; natsort($rf);
    foreach (array_values($rf) as $k => $pp) { $nm = 'design-ref-' . ($k + 1) . '.jpg'; if (copy($pp, "$dir/files/$nm")) $drefs[] = $nm; }
    $aiDesign = ['refs' => $drefs, 'photos' => $dphotos, 'links' => array_map(fn($l) => $l['url'] ?? '', $dm['links'] ?? []), 'file' => 'design.html', 'id' => $adz['id'], 'version' => $dv, 'occasion' => $dm['occasion'] ?? '', 'prompt' => $dm['prompt'] ?? '',
      'changes' => array_values(array_filter(array_map(fn($x) => $x['ask'] ?? '', array_slice($dm['versions'] ?? [], 0, $dv)))), 'notice' => $dm['notice'] ?? '', 'motion' => $dm['motion'] ?? ''];
    $dm['ordered'] = $ref; file_put_contents("$ddir/meta.json", json_encode($dm, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  }
}
$gameOff = 0;
if ($aiDesign) { if (!defined('DZ_LIB_ONLY')) define('DZ_LIB_ONLY', true); require_once __DIR__ . '/design.php'; design_stats('ordered');
  /* 🎁 a game won in Dearie Studio while this design was made: 10% off */
  if (!empty($dm['reward']['pct'])) { $gameOff = (int)round($amount * min(10, (int)$dm['reward']['pct']) / 100); $amount -= $gameOff; $aiDesign['game_discount'] = $gameOff; } }
$order = ['ref'=>$ref,'token'=>bin2hex(random_bytes(16)),'created'=>time(),'status'=>'created',
  'name'=>$name,'email'=>$email,'phone'=>$phone,'wa_optin'=>!empty($_POST['wa_optin']),'occasion'=>$occasion,'occasion_other'=>$occOther,'recipient'=>$recipient,
  'needed_by'=>$needed,'vibe'=>$vibe,'manual'=>$occasion === WEDDING,'sections'=>$sections,'section_notes'=>$secOther !== '' ? "Their own section idea (\"Something else\"): $secOther" : '','story'=>$story,'slug'=>$slug,'files'=>$saved,'music'=>$music,'wedding'=>$wedding,'music_plan'=>['when'=>$mWhen,'after'=>$mAfter,'note'=>$mNote],'inspiration'=>['links'=>$inspo,'note'=>$inspoNote,'screenshot'=>$inspoFile,'references'=>$refs],
  'amount'=>$amount,'game_discount'=>$gameOff,'media_later'=>$p('media_later', 2) === '1','launch'=>$launch,'list_price'=>$listPrice,'revisions'=>[],'emails'=>[],
  'ref_source'=>$refSource,'ref_detail'=>$refDetail,'cupid'=>$cupid,'landing'=>$landing,'ip_hash'=>substr(hash('sha256', client_ip()), 0, 12),'ai_draft'=>$aiDraft,'ai_design'=>$aiDesign,'countdown'=>$countdown,'pin'=>$pin];
try {
  $rz = rzp('POST', 'orders', ['amount'=>$amount * 100,'currency'=>'INR','receipt'=>$ref,'notes'=>['ref'=>$ref,'page'=>$slug]]);
} catch (RuntimeException $e) { fail('We could not start the payment. Please try again in a minute.', 502); }
$order['rzp_order_id'] = $rz['id'];
save_order($order);

json_out(['ok'=>true,'ref'=>$ref,'slug'=>$slug,'url'=>SITE . "/$slug/",'amount'=>$amount,'game_discount'=>$gameOff,
  'key'=>cfg('rzp_key_id'),'rzp_order_id'=>$rz['id'],'prefill'=>['name'=>$name,'email'=>$email,'contact'=>$phone]]);
