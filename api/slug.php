<?php
/* Live check for the page address field. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
rate_limit('slug', 80, 300, 'Slow down a little.');
$s = slugify((string)($_GET['s'] ?? ''));
if (strlen($s) < 3) json_out(['ok' => true, 'slug' => $s, 'available' => false, 'reason' => 'Use at least 3 letters or numbers']);
json_out(['ok' => true, 'slug' => $s, 'available' => !slug_taken($s)]);
