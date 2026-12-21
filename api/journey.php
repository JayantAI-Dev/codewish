<?php
/* Form journeys: how far each visitor got in the order form, so drop-off points can be fixed.
   Before an order is placed only the first name, the choices made (occasion, number of sections) and which
   steps have something in them are kept: never the email, phone, story or photos. The one exception is the
   email of someone who ticks "Email me a reminder", kept only to send that one reminder.
   The form says "your progress is saved as you go", and the privacy page explains it. One small file per journey. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/stats.php';
header('Cache-Control: no-store');
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($origin !== '' && $origin !== SITE && !cfg('mock'))) { http_response_code(204); exit; }
if (stats_is_bot(substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300))) { http_response_code(204); exit; }
rate_limit('journey', 240, 3600);
$in = json_decode((string)file_get_contents('php://input', false, null, 0, 4096), true);
if (!is_array($in)) { http_response_code(204); exit; }
try { journey_save($in); } catch (Throwable $e) { error_log('journey: ' . $e->getMessage()); }
http_response_code(204);

function journey_save(array $in): void {
  $jid = (string)($in['jid'] ?? '');
  if (!preg_match('/^[a-f0-9]{16}$/', $jid)) return;
  $f = journeys_dir() . "/$jid.json";
  $j = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
  $now = time();
  if (!$j) {
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300);
    $j = ['jid' => $jid, 'created' => $now, 'device' => stats_device($ua),
          'source' => stats_source((string)($in['ref'] ?? ''), (string)($in['us'] ?? ''), (string)($in['r'] ?? ''))];
  }
  $j['updated'] = $now;
  // first name only: the first word, letters only
  $first = preg_replace('/[^\p{L}\p{M}\'.\-]/u', '', (string)preg_split('/\s+/u', trim((string)($in['first'] ?? '')))[0]);
  $j['first'] = mb_substr($first, 0, 30);
  $occ = (string)($in['occ'] ?? '');
  $j['occ'] = in_array($occ, OCCASIONS, true) ? $occ : '';
  $j['nsec'] = max(0, min(30, (int)($in['nsec'] ?? 0)));
  $steps = [];
  foreach (JOURNEY_STEPS as $k => $label) $steps[$k] = !empty($in['steps'][$k]);
  $j['steps'] = $steps;
  $j['reached'] = max((int)($j['reached'] ?? -1), max(-1, min(count(JOURNEY_STEPS) - 1, (int)($in['reached'] ?? -1))));
  // the reminder: only with a tick, and only then is the email kept
  $remind = !empty($in['remind']);
  $email = trim((string)($in['email'] ?? ''));
  if ($remind && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 120) { $j['remind'] = true; $j['email'] = $email; }
  else { $j['remind'] = false; unset($j['email']); }
  // the step on screen, and what went wrong for them (messages they were shown, script errors), kept short
  $at = (string)($in['at'] ?? ''); if (isset(JOURNEY_STEPS[$at])) $j['at'] = $at;
  foreach (['err' => 'errs', 'jserr' => 'jserrs'] as $k => $list) { $m = trim(mb_substr(strip_tags((string)($in[$k] ?? '')), 0, 200));
    if ($m !== '') { $m = preg_replace('/[^@\s]+@[^@\s]+/', '[email]', $m); $j[$list] = array_slice(array_merge($j[$list] ?? [], [[$now, $j['at'] ?? '', $m]]), -8); } }
  // linked to an order once the form is submitted
  $ref = (string)($in['order'] ?? '');
  if (preg_match('/^D\d{6}-[A-F0-9]{6}$/', $ref)) $j['order'] = $ref;
  file_put_contents($f, json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
  @chmod($f, 0600);
}
