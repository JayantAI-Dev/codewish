<?php
/* Counts a page view or a step (form started, payment opened). Sent by /t.js with navigator.sendBeacon. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/stats.php';
header('Cache-Control: no-store');
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($origin !== '' && $origin !== SITE && !cfg('mock'))) { http_response_code(204); exit; }
rate_limit('hit', 300, 3600);
$in = json_decode((string)file_get_contents('php://input', false, null, 0, 2048), true);
if (is_array($in)) { try { stats_record($in); } catch (Throwable $e) { error_log('stats: ' . $e->getMessage()); } }
http_response_code(204);
