<?php
/* Serves a Wish Week page at /w/<slug>/ (and its photo at /w/<slug>/photo). */
declare(strict_types=1);
require __DIR__ . '/wishlib.php';
$w = wish_by_slug((string)($_GET['s'] ?? ''));
$show = $w && in_array($w['status'] ?? '', ['live', 'review', 'sent'], true);
if (!$show) { http_response_code(404); header('Content-Type: text/html; charset=utf-8'); readfile(dirname(__DIR__) . '/404.html'); exit; }
if (isset($_GET['img'])) {
  $f = wish_path($w['ref']) . '/' . basename((string)$w['photo']);
  if (!$w['photo'] || !is_file($f)) { http_response_code(404); exit; }
  header('Content-Type: ' . (['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($f, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
  header('Cache-Control: public, max-age=86400'); header('Content-Length: ' . filesize($f)); readfile($f); exit;
}
$d = wish_public($w);
$secret = $w['door'] === 'secret';
$title = $secret ? 'Someone made a wish for you ✨' : $w['greeting'] . ' from ' . $w['from'];
$desc = $secret ? 'Tap to open a secret wish, made just for you.' : 'A little wish page, made with Dearest.';
$meta = '<meta property="og:title" content="' . h($title) . '"><meta property="og:description" content="' . h($desc) . '"><meta property="og:image" content="' . SITE . '/assets/og-dearest.jpg"><meta property="og:url" content="' . h(wish_url($w)) . '"><meta name="twitter:card" content="summary_large_image">';
$html = (string)file_get_contents(dirname(__DIR__) . '/wish/page.html');
$html = str_replace(['<title>A wish for you · Dearest</title>', '<!--WISH_META-->', '<!--WISH_JSON-->'],
  ['<title>' . h($title) . ' · Dearest</title>', $meta, str_replace('</', '<\/', json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP))], $html);
header('Content-Type: text/html; charset=utf-8'); header('X-Robots-Tag: noindex'); header('Cache-Control: no-cache');
echo $html;
