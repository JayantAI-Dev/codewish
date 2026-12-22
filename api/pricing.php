<?php
/* Public price list for the website: regular and launch prices, and how many launch spots are left. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
header('Cache-Control: no-store');
$left = launch_left();
json_out(['ok' => true, 'regular' => PRICE_REGULAR, 'launch' => PRICE_LAUNCH, 'spots' => LAUNCH_SPOTS, 'left' => $left,
  'active' => $left > 0, 'extra' => EXTRA_PRICE, 'sections' => BASE_SECTIONS, 'cap' => PRICE_CAP, 'revision' => REVISION_PRICE, 'video_addon' => VIDEO_ADDON, 'wa' => wa_enabled()]);
