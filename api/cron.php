<?php
/* Runs every few minutes (Hostinger cron). Moves orders along:
   paid      -> pushed to the private GitHub repo for the builder (synced)
   synced    -> builder marked it delivered and the page is live -> email the link (delivered)
   revisions -> pushed to GitHub, then emailed when the builder marks them done.
   Run: php cron.php   or   https://fromdearest.tech/api/cron.php?key=CRON_KEY */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/stats.php';
if (PHP_SAPI !== 'cli') { if (!hash_equals((string)cfg('cron_key', bin2hex(random_bytes(8))), (string)($_GET['key'] ?? ''))) fail('Forbidden', 403); header('Content-Type: text/plain'); }
if (isset($_GET['push_diag'])) {   // push check: device count, push service answers (no keys or endpoints shown)
  $show = function () { foreach (push_subs() as $i => $s) printf("#%d %s | %s | added %s | last ok %s | last error %s\n", $i + 1,
    parse_url($s['endpoint'], PHP_URL_HOST), $s['device'] ?? '', date('d M H:i', (int)($s['created'] ?? 0)),
    isset($s['last_ok']) ? date('d M H:i', (int)$s['last_ok']) : '-', $s['last_err'] ?? '-'); };
  echo "devices: " . count(push_subs()) . "\n"; $show();
  if (($_GET['push_diag'] ?? '') === 'send') { [$ok, $bad] = push_all('🔔 Dearest test', 'Push check from the server.', '/admin/', 'test'); echo "sent $ok, failed $bad\n"; $show(); }
  exit;
}
if (isset($_GET['journey_diag'])) {   // owner check: what happened to the form journeys of the first names asked about (no emails or phones)
  header('Content-Type: application/json');
  $want = array_filter(array_map(fn($x) => mb_strtolower(trim($x)), explode(',', (string)($_GET['names'] ?? ''))));
  $since = 1797773400; $orders = [];
  foreach (glob(orders_dir() . '/*/order.json') ?: [] as $f) { $o = json_decode((string)@file_get_contents($f), true); if ($o && (int)$o['created'] >= $since) $orders[$o['ref']] = $o; }
  $ist = fn($t) => $t ? (new DateTime('@' . (int)$t))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M H:i:s') : null;
  $out = ['journeys' => [], 'unpaid_orders' => [], 'error_log' => []];
  foreach (glob(journeys_dir() . '/*.json') ?: [] as $f) {
    $j = json_decode((string)@file_get_contents($f), true); if (!$j || (int)($j['created'] ?? 0) < $since) continue;
    if ($want && !in_array(mb_strtolower((string)($j['first'] ?? '')), $want, true)) continue;
    $o = !empty($j['order']) ? ($orders[$j['order']] ?? null) : null;
    $out['journeys'][] = ['first' => $j['first'] ?? '', 'started' => $ist($j['created']), 'last_active' => $ist($j['updated']), 'minutes' => round(((int)$j['updated'] - (int)$j['created']) / 60, 1),
      'device' => $j['device'] ?? '', 'source' => $j['source'] ?? '', 'occasion' => $j['occ'] ?? '', 'sections' => $j['nsec'] ?? 0, 'steps' => $j['steps'] ?? [], 'reached' => $j['reached'] ?? -1,
      'on_step' => $j['at'] ?? null, 'ticked_reminder' => !empty($j['remind']), 'reminder_sent' => $ist($j['reminded'] ?? 0), 'messages' => array_map(fn($e) => [$ist($e[0]), $e[1], $e[2]], $j['errs'] ?? []), 'script_errors' => array_map(fn($e) => [$ist($e[0]), $e[1], $e[2]], $j['jserrs'] ?? []),
      'order' => $o ? ['ref' => $o['ref'], 'status' => $o['status'], 'amount' => $o['amount'], 'paid' => !empty($o['paid_at']), 'created' => $ist($o['created'])] : null];
  }
  foreach ($orders as $o) if (empty($o['paid_at'])) $out['unpaid_orders'][] = ['ref' => $o['ref'], 'first' => preg_split('/\s+/', trim($o['name']))[0], 'created' => $ist($o['created']), 'occasion' => $o['occasion'], 'amount' => $o['amount'], 'status' => $o['status'], 'files' => count($o['files'] ?? [])];
  foreach ([dirname(__DIR__) . '/error_log', __DIR__ . '/error_log', (string)ini_get('error_log')] as $el) if ($el && is_file($el)) {
    $lines = array_slice(file($el, FILE_IGNORE_NEW_LINES) ?: [], -40);
    $out['error_log'][basename(dirname($el)) . '/' . basename($el)] = array_map(fn($l) => preg_replace('/[^@\s]+@[^@\s]+/', '[email]', mb_substr($l, 0, 300)), $lines); }
  echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
if (isset($_GET['design_diag'])) {   // owner check: is the AI designer (/create/) ready?
  $sf = priv_dir() . '/designs/stats.json'; $st = is_file($sf) ? (json_decode((string)file_get_contents($sf), true) ?: []) : [];
  $ef = priv_dir() . '/designs/last_error.txt';
  json_out(['ok' => true, 'key_set' => (string)cfg('anthropic_key', '') !== '', 'model' => (string)cfg('design_model', 'claude-sonnet-5-5'), 'daily_cap' => (int)cfg('design_daily_cap', 150), 'finish_request' => function_exists('litespeed_finish_request') || function_exists('fastcgi_finish_request'), 'max_execution_time' => ini_get('max_execution_time'), 'days' => array_slice($st, -7, null, true), 'last_error' => is_file($ef) ? substr((string)file_get_contents($ef), 0, 300) : null,
    'month_spend_usd_estimate' => (json_decode((string)@file_get_contents(priv_dir() . '/designs/spend.json'), true) ?: [])[date('Y-m')] ?? null, 'month_budget_usd' => (float)cfg('design_month_budget', 90),
    'funnel_7d' => (function () use ($st) { $t = []; foreach (array_slice($st, -7, null, true) as $d) foreach ($d as $k => $v) $t[$k] = ($t[$k] ?? 0) + $v; return array_intersect_key($t, array_flip(['visits', 'asked', 'designs', 'edits', 'text_edits', 'f_unlock', 'ordered', 'paid', 'out_of_tries', 'packs', 'rewards', 'unsafe', 'refused', 'budget_fallback'])); })(),
    'free_tries' => (int)cfg('design_free_uses', 6)]);
}
if (isset($_GET['draft_diag'])) {   // owner check: is the AI draft maker (/create/) ready?
  $sf = priv_dir() . '/drafts/stats.json'; $st = is_file($sf) ? (json_decode((string)file_get_contents($sf), true) ?: []) : [];
  $ef = priv_dir() . '/drafts/last_error.txt';
  json_out(['ok' => true, 'key_set' => (string)cfg('anthropic_key', '') !== '', 'model' => (string)cfg('draft_model', 'claude-haiku-5-5'), 'daily_cap' => (int)cfg('draft_daily_cap', 300), 'curl' => function_exists('curl_init'), 'days' => array_slice($st, -7, null, true), 'last_error' => is_file($ef) ? substr((string)file_get_contents($ef), 0, 300) : null]);
}
if (isset($_GET['wish_diag'])) {   // owner check: is Wish Week ready on this server?
  require_once __DIR__ . '/wishlib.php';
  $d = wishes_dir(); $all = glob($d . '/W*/wish.json') ?: []; $by = [];
  foreach ($all as $f) { $w = json_decode((string)file_get_contents($f), true) ?: []; $k = ($w['door'] ?? '?') . ':' . ($w['status'] ?? '?'); $by[$k] = ($by[$k] ?? 0) + 1; }
  json_out(['gd' => function_exists('imagettftext'), 'fonts' => is_file(__DIR__ . '/fonts/YoungSerif-Regular.ttf'), 'storage_writable' => is_writable($d), 'rzp' => (bool)cfg('rzp_key_id'),
    'secret_opens' => date('c', wish_secret_opens()), 'secret_open_now' => time() >= wish_secret_opens(), 'open' => [cfg('wish_open_from', '2026-12-24'), cfg('wish_open_until', '2027-01-01')], 'wishes' => $by, 'wa_secret_template' => (string)cfg('wa_tpl_secret', '')]);
}
if (isset($_GET['wa_diag'])) {   // owner check: is WhatsApp set up? with &to=<number>, sends one test template
  header('Content-Type: application/json');
  $vt = (string)cfg('wa_verify_token', ''); $as = (string)cfg('wa_app_secret', '');
  $out = ['inbox' => ['verify_token_set' => $vt !== '', 'verify_token_length' => strlen($vt), 'verify_token_has_spaces' => $vt !== trim($vt), 'app_secret_set' => $as !== '', 'app_secret_length' => strlen($as)], 'enabled' => wa_enabled(), 'template_ready' => cfg('wa_tpl_ready', 'dearest_page_ready'), 'template_change' => cfg('wa_tpl_change', 'dearest_change_ready'), 'lang' => cfg('wa_lang', 'en')];
  if (!empty($_GET['to']) && isset($_GET['hello'])) $out['test'] = wa_template((string)$_GET['to'], 'hello_world', [], 'TEST', 'en_US');   // Meta's pre-approved test message
  elseif (!empty($_GET['to'])) $out['test'] = wa_template((string)$_GET['to'], (string)cfg('wa_tpl_ready', 'dearest_page_ready'), ['Jayant', 'Golu', SITE . '/'], 'TEST');
  $log = @file(priv_dir() . '/wa.log', FILE_IGNORE_NEW_LINES) ?: []; $out['recent'] = array_slice($log, -15);
  echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
if (isset($_GET['stats_diag'])) {   // numbers only (no names, emails or phones), for a quick report
  header('Content-Type: application/json');
  echo json_encode(growth_snapshot(1797773400), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
  exit;
}
/* Numbers only (no names, emails or phones): traffic, form journeys and orders since $since.
   Used by stats_diag and by the daily marketing snapshot the Instagram automation reads. */
function growth_snapshot(int $since): array {
  $days = max(1, (int)ceil((time() - $since) / 86400) + 1);
  $st = stats_summary($days);
  $jr = journeys_list($days); $jrows = array_values(array_filter($jr['rows'] ?? $jr, fn($r) => is_array($r) && (int)($r['created'] ?? 0) >= $since));
  $js = ['stops' => $jr['stops'] ?? [], 'started' => count($jrows), 'by_status' => [], 'by_step' => [], 'by_source' => [], 'by_occasion' => []];
  foreach ($jrows as $r) { foreach (['status' => 'by_status', 'reached' => 'by_step', 'source' => 'by_source', 'occ' => 'by_occasion'] as $k => $t) { $v = (string)($r[$k] ?? '—'); $js[$t][$v] = ($js[$t][$v] ?? 0) + 1; } }
  $ord = ['paid' => 0, 'revenue' => 0, 'launch_price' => 0, 'by_occasion' => [], 'by_status' => [], 'by_source' => [], 'unpaid_checkouts' => 0];
  foreach (glob(orders_dir() . '/*/order.json') ?: [] as $f) {
    $o = json_decode((string)@file_get_contents($f), true) ?: []; if ((int)($o['created'] ?? 0) < $since) continue;
    $r = admin_row($o);
    if (empty($o['paid_at'])) { $ord['unpaid_checkouts']++; continue; }
    $ord['paid']++; $ord['revenue'] += $r['revenue']; if (!empty($o['launch'])) $ord['launch_price']++;
    foreach (['occasion' => 'by_occasion', 'label' => 'by_status', 'ref_source' => 'by_source'] as $k => $t) { $v = (string)($r[$k] ?: '—'); $ord[$t][$v] = ($ord[$t][$v] ?? 0) + 1; }
  }
  return ['since' => date('c', $since), 'now' => date('c'), 'traffic' => ['totals' => $st['totals'] ?? null, 'daily' => $st['daily'] ?? null, 'sources' => $st['sources'] ?? null, 'pages' => array_slice($st['pages'] ?? [], 0, 12), 'devices' => $st['devices'] ?? null, 'countries' => $st['countries'] ?? null],
    'form' => $js, 'orders' => $ord, 'launch_spots_left' => launch_left(), 'circle_members' => count(cupid_all())];
}
if (isset($_GET['mail_diag'])) {   // email check: alert list, how mail is sent, recent sends (addresses masked)
  echo 'alert emails: ' . implode(', ', array_map('mask_email', owner_emails())) . (owner_emails() ? '' : '(none!)') . "\n";
  echo 'source: ' . (isset(settings()['alert_emails']) ? 'dashboard settings' : 'secrets owner_email') . "\n";
  echo 'sending via: ' . (cfg('smtp_pass') ? 'SMTP ' . cfg('smtp_host', '?') . ':' . cfg('smtp_port', '?') : 'PHP mail()') . ' from ' . cfg('mail_from', 'hello@fromdearest.tech') . "\n";
  if (($_GET['mail_diag'] ?? '') === 'send') foreach (owner_emails() as $e) { $ok = send_mail($e, '🔔 Dearest test alert', mail_layout('Test alert', '<p style="margin:0">If you can read this, owner alerts reach this inbox.</p>', '', '', ['owner' => true, 'kicker' => 'Owner alert'])); echo mask_email($e) . ': ' . ($ok ? 'sent' : 'FAILED ' . $GLOBALS['MAIL_LAST_ERROR']) . "\n"; }
  $f = priv_dir() . '/mail.log'; echo "\nrecent sends:\n";
  foreach (array_slice(is_file($f) ? file($f, FILE_IGNORE_NEW_LINES) : [], -25) as $l) echo preg_replace_callback('/[\w.+-]+@[\w.-]+/', fn($m) => mask_email($m[0]), $l) . "\n";
  exit;
}
if (!cfg('github_token')) { echo "GitHub is not configured\n"; exit; }

$lock = fopen(orders_dir() . '/.cron.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) { echo "already running\n"; exit; }
$log = function (string $m) { echo date('H:i:s') . " $m\n"; };

function page_live(string $slug): bool {
  if (cfg('mock')) return true;
  $ch = curl_init(SITE . '/' . $slug . '/?cb=' . time());
  curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => true]);
  curl_exec($ch); $c = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  return $c === 200;
}
function builder_status(string $ref): array {
  $raw = gh('GET', "contents/orders/$ref/status.json", null, true);
  return $raw ? (json_decode((string)$raw, true) ?: []) : [];
}
function push_brief(array $o, array $extra = []): void {
  $files = ["orders/{$o['ref']}/brief.json" => ['content' => json_encode(public_brief($o), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]];
  gh_commit($files + $extra, "Order {$o['ref']} update");
}

$GLOBALS['OWED_MAIL'] = [];
foreach (glob(orders_dir() . '/*/order.json') ?: [] as $f) {
  $ref = basename(dirname($f));
  try {
    with_lock($ref, function () use ($ref, $log) {
      $o = load_order($ref); if (!$o) return;
      if (!empty($o['refunded'])) return;   // refunded from the dashboard: stop working on it
      /* paid orders whose emails haven't gone yet (cut off, mail server hiccup): retry for a day */
      if (!empty($o['paid_at']) && $o['paid_at'] > time() - 86400) {
        if (!isset($o['mail_pending']) && empty($o['emails']['owner_new'])) { $o['mail_pending'] = ['owner_new']; save_order($o); }   // orders from before this check: owner alert only
        if (!empty($o['mail_pending'])) { $log("$ref sending owed emails: " . implode(',', $o['mail_pending'])); $GLOBALS['OWED_MAIL'][] = $ref; }
      }
      if (in_array($o['status'], ['paid', 'synced'], true) && !empty($o['paid_at']) && $o['paid_at'] < time() - 3 * 3600 && empty($o['emails']['slow'])) {
        $o['emails']['slow'] = time(); save_order($o); $log("$ref slow alert");
        notify_owner("⏰ Not delivered after 3 hours: {$o['recipient']} ($ref)", mail_layout('An order is running late', '<p style="margin:0">This order was paid ' . round((time() - $o['paid_at']) / 3600, 1) . ' hours ago and the page is not live yet. Customers are promised delivery within 4 hours.</p><p style="margin:12px 0 0">Check that the scheduled builder task is running, or build it yourself.</p>', 'Open dashboard', SITE . '/admin/',
          ['owner' => true, 'kicker' => 'Owner alert', 'card' => ['Order' => h($ref), 'For' => h($o['recipient']), 'Customer' => h($o['name']) . '<br>' . h($o['email']) . '<br>' . h($o['phone']), 'Page' => h(page_url($o))]]),
          'Paid ' . round((time() - $o['paid_at']) / 3600, 1) . " hours ago and not live yet. Promise is 4 hours.", $ref);
      }
      $dir = order_path($ref);

      if ($o['status'] === 'created' && time() - $o['created'] > 2 * 86400) {   // abandoned checkout: remove uploads
        array_map('unlink', glob("$dir/files/*") ?: []); $o['status'] = 'abandoned'; save_order($o); $log("$ref abandoned"); return;
      }
      if ($o['status'] === 'paid') {
        $extra = [];
        foreach ($o['files'] as $x) $extra["orders/$ref/files/{$x['file']}"] = "$dir/files/{$x['file']}";
        if ($o['music']) $extra["orders/$ref/files/{$o['music']}"] = "$dir/files/{$o['music']}";
        if ($s = $o['inspiration']['screenshot'] ?? null) $extra["orders/$ref/files/$s"] = "$dir/files/$s";
        foreach ($o['inspiration']['references'] ?? [] as $s) $extra["orders/$ref/files/$s"] = "$dir/files/$s";   // design screenshots / screen recordings
        if ($df = $o['ai_design']['file'] ?? null) if (is_file("$dir/files/$df")) $extra["orders/$ref/files/$df"] = "$dir/files/$df";   // the page they designed on /create/
        foreach (array_merge($o['ai_design']['photos'] ?? [], $o['ai_design']['refs'] ?? []) as $df) if (is_file("$dir/files/$df")) $extra["orders/$ref/files/$df"] = "$dir/files/$df";
        push_brief($o, $extra);
        $o['status'] = 'synced'; $o['synced_at'] = time(); save_order($o); $log("$ref pushed to builder");
        return;
      }
      if ($o['status'] === 'synced') {
        $st = builder_status($ref);
        if (($st['status'] ?? '') === 'needs_help' && empty($o['emails']['help'])) {
          $o['needs_help'] = clean((string)($st['message'] ?? 'No message'), 500);
          notify_owner("⚠️ Needs you: {$o['recipient']} ($ref)", mail_layout('The builder needs your help', '<p style="margin:0">Order ' . h($ref) . ' for ' . h($o['recipient']) . ' could not be finished automatically. Here is what the builder said:</p>', 'Open dashboard', SITE . '/admin/',
            ['owner' => true, 'kicker' => 'Owner alert', 'quote' => $o['needs_help'], 'card' => ['Customer' => h($o['name']) . '<br>' . h($o['email']) . '<br>' . h($o['phone']), 'Page' => h(page_url($o)), 'Needed by' => h($o['needed_by'])]]),
            mb_substr('Builder: ' . $o['needs_help'], 0, 140), $ref);
          $o['emails']['help'] = time(); save_order($o); return;
        }
        if (($st['status'] ?? '') === 'building' && empty($o['emails']['building'])) {
          $o['building_at'] = time(); $o['emails']['building'] = time(); save_order($o); $log("$ref being built");
          notify_owner("🛠️ Being built: {$o['recipient']} ($ref)", mail_layout('Your order is being built', '<p style="margin:0">The builder has started on ' . h($o['recipient']) . '\'s page. You\'ll get another alert the moment it\'s live.</p>', 'Open dashboard', SITE . '/admin/#order=' . rawurlencode($ref),
            ['owner' => true, 'kicker' => 'Owner alert', 'card' => ['Order' => h($ref), 'For' => h($o['recipient']) . ' · ' . h($o['occasion']), 'Customer' => h($o['name']), 'Page' => h(page_url($o)), 'Paid' => '₹' . (int)$o['amount'] . (!empty($o['paid_at']) ? ' · ' . round((time() - $o['paid_at']) / 60) . ' min ago' : '')]]),
            "Building {$o['recipient']}'s page now.", $ref);
          return;
        }
        if (($st['status'] ?? '') === 'delivered' && page_live($o['slug'])) {
          if (!empty($o['manual']) && empty($st['team_ok'])) { $log("$ref wedding invite built, waiting for the team's go-ahead before emailing"); return; }   // team sets team_ok in status.json
          if (gh('GET', "contents/orders/$ref/HOLD_EMAIL", null, true) !== null) { $log("$ref built, but held by the owner before emailing"); return; }   // owner wants to check or redo it first
          if (!empty($st['video'])) {   // wedding invites: wait (up to 30 min) for the video to finish deploying, so it can go in the email
            $o['video'] = basename((string)$st['video']);
            if (!is_file(video_path($o))) { $o['video_wait'] = $o['video_wait'] ?? time(); save_order($o);
              if (time() - $o['video_wait'] < 1800) { $log("$ref waiting for the video invite to deploy"); return; }
              unset($o['video']); $log("$ref video invite missing, delivering without it"); }
          }
          $o['status'] = 'delivered'; $o['delivered_at'] = time(); unset($o['needs_help']);   // the 2-hour change window starts now
          mail_ready($o); wa_ready($o); save_order($o); $log("$ref delivered and emailed" . (!empty($o['wa_optin']) ? (wa_enabled() ? ' + WhatsApp' : ' (WhatsApp not set up)') : ''));
          mail_owner_delivered($o);
          if (!empty($o['cupid']) && empty($o['cupid']['self']) && empty($o['emails']['cupid_earned']) && mail_cupid_earned($o)) { $o['emails']['cupid_earned'] = time(); save_order($o); }
        }
        return;
      }
      if ($o['status'] === 'delivered') {
        $changed = false;
        foreach (array_keys($o['revisions']) as $i) {
          $r = $o['revisions'][$i];
          if ($r['status'] === 'requested') {
            $extra = ["orders/$ref/revisions/{$r['n']}.json" => ['content' => json_encode(array_filter(['n' => $r['n'], 'kind' => $r['kind'] ?? null, 'text' => $r['text'], 'files' => $r['files'] ?? null, 'music' => $r['music'] ?? null, 'created' => $r['created']]), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)]];
            foreach (array_merge(array_column($r['files'] ?? [], 'file'), !empty($r['music']) ? [$r['music']] : []) as $fn) $extra["orders/$ref/files/$fn"] = order_path($ref) . "/files/$fn";   // photos & song sent later
            push_brief($o, $extra);
            $o['revisions'][$i]['status'] = 'synced'; $changed = true; $log("$ref revision {$r['n']} pushed");
          } elseif ($r['status'] === 'synced') {
            $st = builder_status($ref);
            if (in_array($r['n'], $st['revisions_done'] ?? [], true) && page_live($o['slug'])) {
              if (!empty($st['video']) && is_file(dirname(__DIR__) . '/' . $o['slug'] . '/' . basename((string)$st['video']))) $o['video'] = basename((string)$st['video']);
              $o['revisions'][$i]['status'] = 'emailed'; $changed = true; $log("$ref revision {$r['n']} emailed");
              mail_revision_live($o, $o['revisions'][$i]); wa_ready($o, 'change');
            }
          }
        }
        if ($changed) save_order($o);
      }
    });
  } catch (Throwable $e) { $log("$ref ERROR " . $e->getMessage()); }
}
/* Dearest Circle: every Friday from 8 pm IST, one reminder to the team with who to pay and how much */
try {
  $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
  $wk = $now->format('o-W'); $st = settings();
  if ($now->format('N') === '5' && (int)$now->format('G') >= 20 && (int)$now->format('G') < 22 && ($st['cupid_friday'] ?? '') !== $wk) {
    $st['cupid_friday'] = $wk; save_settings($st);
    $led = cupid_ledger(); $rows = []; $total = 0;
    foreach (cupid_all() as $m) { $s = cupid_summary($m, $led[$m['code']] ?? []); if ($s['due'] > 0) { $rows[$m['name'] . ' · ' . $m['code']] = '₹' . $s['due'] . '<br><span style="font-weight:400;color:#6b4a55">' . h(cupid_payout_text($m)) . '</span>'; $total += $s['due']; } }
    if ($rows) { $log('cupid friday reminder: ' . count($rows) . " people, ₹$total");
      notify_owner('💌 Circle payouts today: ' . count($rows) . ' ' . (count($rows) === 1 ? 'person' : 'people') . ", ₹$total", mail_layout('Dearest Circle payouts due',
        '<p style="margin:0">It is payout Friday. Please send these between 8 and 10 pm, then press <b>Mark paid</b> for each person on the Dearest Circle page so they get a confirmation email.</p>',
        'Open Dearest Circle', SITE . '/admin/circle/', ['owner' => true, 'kicker' => 'Owner alert', 'card' => $rows + ['Total' => "₹$total"]]),
        count($rows) . " members to pay, ₹$total in total.");
    }
  }
} catch (Throwable $e) { $log('cupid friday ERROR ' . $e->getMessage()); }
/* Marketing: once a day after 8 am IST, push a numbers-only snapshot (last 7 days, and since launch) to the private
   orders repo, for the weekly Instagram growth report. No names, emails or phones. */
try {
  $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')); $day = $now->format('Y-m-d'); $st = settings();
  if ((int)$now->format('G') >= 8 && ($st['mkt_snap'] ?? '') !== $day) {
    $st['mkt_snap'] = $day; save_settings($st);
    $snap = ['date' => $day, 'last_7_days' => growth_snapshot(time() - 7 * 86400), 'since_launch' => growth_snapshot(1797773400)];
    gh_commit(['marketing/stats/' . $day . '.json' => ['content' => json_encode($snap, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]], "Marketing snapshot $day");
    $log("marketing snapshot $day pushed");
  }
} catch (Throwable $e) { $log('marketing snapshot ERROR ' . $e->getMessage()); }
foreach ($GLOBALS['OWED_MAIL'] as $r) { try { send_pending_mails($r); } catch (Throwable $e) { $log("$r owed mail ERROR " . $e->getMessage()); } }
try { journey_reminders($log); } catch (Throwable $e) { $log('reminders ERROR ' . $e->getMessage()); }
$log('done');
