<?php
/* "Add your photos & song" after ordering.
   GET  ?o=REF&t=TOKEN            -> what this order has so far
   POST (multipart) o, t, photos[] (up to 6), music, note
     before the builder has the order: the files join the order itself
     once it is being built or delivered: a free 'media' revision, which the builder uses to swap illustrations for the photos */
declare(strict_types=1);
require __DIR__ . '/lib.php';
const MEDIA_MAX_PHOTOS = 6;

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
rate_limit($post ? 'media-post' : 'media-get', $post ? 8 : 60, $post ? 3600 : 600);
$in = $post ? $_POST : $_GET;
$ref = (string)($in['o'] ?? ''); $tok = (string)($in['t'] ?? '');
$o = preg_match('/^D\d{6}-[A-F0-9]{6}$/', $ref) ? load_order($ref) : null;
if (!preg_match('/^[a-f0-9]{32}$/', $tok) || !$o || !hash_equals($o['token'], $tok) || !empty($o['refunded']) || empty($o['paid_at']))
  fail('This link is not valid. Please use the link from your email.', 404);

$view = fn(array $o) => ['ok' => true, 'ref' => $o['ref'], 'recipient' => $o['recipient'], 'name' => first_name($o['name']), 'url' => page_url($o),
  'delivered' => ($o['status'] ?? '') === 'delivered', 'received' => media_received($o), 'open' => media_open($o),
  'has_photos' => count($o['files'] ?? []), 'has_music' => !empty($o['music']), 'max_photos' => MEDIA_MAX_PHOTOS,
  'until' => !empty($o['delivered_at']) ? ist_time((int)$o['delivered_at'] + MEDIA_DAYS * 86400) : ''];
if (!$post) json_out($view($o));

if (!media_open($o)) fail('Photos and the song could be added for ' . MEDIA_DAYS . ' days after delivery. Please email hello@fromdearest.tech and we will help.');
$note = clean((string)($in['note'] ?? ''), 600);

$res = with_lock($ref, function () use ($ref, $note) {
  $o = load_order($ref); $dir = order_path($ref) . '/files'; if (!is_dir($dir)) mkdir($dir, 0700, true);
  $fi = new finfo(FILEINFO_MIME_TYPE); $stamp = date('His');
  $imgT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
  $audT = ['audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'audio/aac' => 'aac', 'video/mp4' => 'm4a'];
  $saved = []; $music = null; $made = [];
  try {
    $ph = $_FILES['photos'] ?? null;
    if ($ph && is_array($ph['name'])) {
      $n = 0;
      foreach (array_keys($ph['name']) as $k) {
        if (($ph['error'][$k] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        if (++$n > MEDIA_MAX_PHOTOS) throw new RuntimeException('Please add up to ' . MEDIA_MAX_PHOTOS . ' photos at a time.');
        if ($ph['error'][$k] !== UPLOAD_ERR_OK) throw new RuntimeException('One of the photos could not be uploaded. Please try again.');
        if ($ph['size'][$k] > IMG_MAX_BYTES) throw new RuntimeException('One of the photos is too large (6 MB max).');
        $mime = $fi->file($ph['tmp_name'][$k]); if (!isset($imgT[$mime])) throw new RuntimeException('Please add photos as JPG, PNG or WebP.');
        $name = "added-$stamp-$n." . $imgT[$mime];
        if (!move_uploaded_file($ph['tmp_name'][$k], "$dir/$name")) throw new RuntimeException('Upload failed. Please try again.');
        $made[] = "$dir/$name"; $saved[] = ['file' => $name, 'section' => 'Added later'];
      }
    }
    $m = $_FILES['music'] ?? null;
    if ($m && ($m['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
      if ($m['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('The song could not be uploaded. Please try again.');
      if ($m['size'] > MUSIC_MAX_BYTES) throw new RuntimeException('The song is too large (10 MB max).');
      $mime = $fi->file($m['tmp_name']); if (!isset($audT[$mime])) throw new RuntimeException('Please add the song as MP3 or M4A.');
      $music = "song-$stamp." . $audT[$mime];
      if (!move_uploaded_file($m['tmp_name'], "$dir/$music")) throw new RuntimeException('Upload failed. Please try again.');
      $made[] = "$dir/$music";
    }
    if (!$saved && !$music) throw new RuntimeException('Please choose at least one photo or a song.');
  } catch (RuntimeException $e) { foreach ($made as $f) @unlink($f); return ['err' => $e->getMessage()]; }

  if (in_array($o['status'], ['created', 'paid'], true)) {   // builder hasn't started: just part of the order
    $o['files'] = array_merge($o['files'] ?? [], $saved); if ($music) $o['music'] = $music;
    if ($note !== '') $o['section_notes'] = trim(($o['section_notes'] ?? '') . "\nAbout the photos and song: $note");
    $o['media_added'] = time();
  } else {   // being built or delivered: a free revision that swaps illustrations for the real thing
    $n = count($o['revisions']) + 1;
    $txt = 'Please add the photos' . ($music ? ' and the song' : '') . ' sent by the customer, replacing the illustrations.' . ($note !== '' ? " Customer's note: $note" : '');
    $o['revisions'][] = ['n' => $n, 'kind' => 'media', 'text' => $txt, 'files' => $saved, 'music' => $music, 'created' => time(), 'paid' => false, 'status' => 'requested'];
  }
  save_order($o);
  return ['o' => $o, 'photos' => count($saved), 'music' => (bool)$music];
});
if (isset($res['err'])) fail($res['err']);
$o = $res['o'];
notify_owner("📸 Photos added: {$o['recipient']} ({$o['ref']})", mail_layout('Customer added photos & song',
  '<p style="margin:0">' . h($o['name']) . ' sent ' . $res['photos'] . ' photo' . ($res['photos'] === 1 ? '' : 's') . ($res['music'] ? ' and a song' : '') . ' for ' . h($o['recipient']) . '\'s page. The builder will add them automatically.</p>',
  'Open dashboard', SITE . '/admin/#order=' . rawurlencode($o['ref']), ['owner' => true, 'kicker' => 'Owner alert']), 'Photos and song are on the way to the builder.', $o['ref']);
json_out($view($o) + ['added' => ['photos' => $res['photos'], 'music' => $res['music']]]);
