<?php
/* Visitor stats: cookie-free and private. No IP address, cookie or device ID is ever stored.
   A visitor is a daily-changing anonymous code (a keyed hash of IP + browser that resets every day),
   so the same person can't be followed from one day to the next. One file per day in ../private/stats. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

const STATS_PAGES = ['/' => 'Home', '/terms/' => 'Terms', '/privacy/' => 'Privacy', '/refunds/' => 'Refunds', '/delivery/' => 'Delivery', '/contact/' => 'Contact', '/revise/' => 'Change request page'];
const STATS_EVENTS = ['view', 'form', 'pay'];

function stats_dir(): string { $d = priv_dir() . '/stats'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }
function stats_tz(): DateTimeZone { static $z = null; return $z ??= new DateTimeZone('Asia/Kolkata'); }
function stats_day(int $t): string { return (new DateTime('@' . $t))->setTimezone(stats_tz())->format('Y-m-d'); }

function stats_is_bot(string $ua): bool {
  return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|skype|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python|httpclient|okhttp|go-http|java\//i', $ua);
}
function stats_device(string $ua): string {
  if (preg_match('/iPad|Tablet|Nexus (7|9|10)|SM-T|Kindle|Silk/i', $ua)) return 'Tablet';
  if (preg_match('/Mobi|Android|iPhone|iPod/i', $ua)) return 'Phone';
  return 'Computer';
}
/* Turn ?ref=, utm_source or the referring site into a readable source name */
function stats_source(string $ref, string $utm, string $referrer): string {
  $ref = strtolower(preg_replace('/[^a-z0-9_.-]/i', '', $ref)); $utm = strtolower(preg_replace('/[^a-z0-9_.-]/i', '', $utm));
  $named = ['instagram' => 'Instagram', 'ig' => 'Instagram', 'whatsapp' => 'WhatsApp', 'wa' => 'WhatsApp', 'facebook' => 'Facebook', 'fb' => 'Facebook',
            'youtube' => 'YouTube', 'yt' => 'YouTube', 'google' => 'Google', 'poster' => 'Poster (QR code)', 'qr' => 'QR code', 'linkedin' => 'LinkedIn', 'x' => 'X (Twitter)', 'twitter' => 'X (Twitter)', 'email' => 'Email'];
  foreach ([$ref, $utm] as $k) if ($k !== '') return $named[$k] ?? ('Link: ' . substr($k, 0, 30));
  $host = strtolower((string)parse_url($referrer, PHP_URL_HOST));
  $host = preg_replace('/^(www|m|l|lm|mobile)\./', '', $host);
  if ($host === '' || $host === 'fromdearest.tech') return 'Direct / WhatsApp';
  $map = ['instagram.com' => 'Instagram', 'facebook.com' => 'Facebook', 'fb.com' => 'Facebook', 't.co' => 'X (Twitter)', 'twitter.com' => 'X (Twitter)', 'x.com' => 'X (Twitter)',
          'youtube.com' => 'YouTube', 'linkedin.com' => 'LinkedIn', 'lnkd.in' => 'LinkedIn', 'pinterest.com' => 'Pinterest', 'reddit.com' => 'Reddit',
          'bing.com' => 'Bing', 'duckduckgo.com' => 'DuckDuckGo', 'yahoo.com' => 'Yahoo', 'chatgpt.com' => 'ChatGPT', 'claude.ai' => 'Claude', 'perplexity.ai' => 'Perplexity'];
  if (isset($map[$host])) return $map[$host];
  if (preg_match('/(^|\.)google\./', $host)) return 'Google';
  return substr($host, 0, 40);
}

/* Record one hit (called by hit.php) */
function stats_record(array $in): void {
  $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300);
  if (stats_is_bot($ua)) return;
  $e = in_array($in['e'] ?? 'view', STATS_EVENTS, true) ? $in['e'] : 'view';
  $p = (string)parse_url('/' . ltrim((string)($in['p'] ?? '/'), '/'), PHP_URL_PATH);
  if ($p !== '' && substr($p, -1) !== '/' && isset(STATS_PAGES[$p . '/'])) $p .= '/';
  if (!isset(STATS_PAGES[$p])) $p = '/(other)';
  $now = time(); $day = stats_day($now);
  $v = substr(hash_hmac('sha256', client_ip() . '|' . $ua, (string)cfg('cron_key', 'dearest') . '|' . $day), 0, 12);
  $row = ['t' => $now, 'v' => $v, 'e' => $e, 'p' => $p];
  if ($e === 'view') {
    $row['s'] = stats_source((string)($in['ref'] ?? ''), (string)($in['us'] ?? ''), (string)($in['r'] ?? ''));
    $row['d'] = stats_device($ua);
    $cc = strtoupper((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['HTTP_X_COUNTRY_CODE'] ?? ''));
    if (preg_match('/^[A-Z]{2}$/', $cc)) $row['c'] = $cc;
  }
  $f = stats_dir() . "/$day.jsonl";
  if (is_file($f) && filesize($f) > 40 * 1024 * 1024) return;   // safety cap per day
  file_put_contents($f, json_encode($row, JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
  @chmod($f, 0600);
}

/* Summary for the admin dashboard: the last $days days (1 = today), in India time */
function stats_summary(int $days): array {
  $days = max(1, min(366, $days)); $now = time();
  $daily = []; $tot = ['visitors' => 0, 'views' => 0, 'form' => 0, 'pay' => 0];
  $src = []; $pages = []; $dev = []; $cty = []; $live = [];
  for ($i = $days - 1; $i >= 0; $i--) {
    $day = stats_day($now - $i * 86400);
    $vis = []; $views = 0; $form = []; $pay = []; $first = [];
    $f = stats_dir() . "/$day.jsonl";
    if (is_file($f)) {
      $h = fopen($f, 'r');
      while ($h && ($ln = fgets($h)) !== false) {
        $r = json_decode($ln, true); if (!$r || empty($r['v'])) continue;
        $v = $r['v'];
        if ($r['e'] === 'view') {
          $views++; $vis[$v] = 1;
          $pk = $r['p'] ?? '/'; $pages[$pk]['views'] = ($pages[$pk]['views'] ?? 0) + 1; $pages[$pk]['vis']["$day$v"] = 1;
          if (!isset($first[$v])) $first[$v] = $r;                          // the visit's first page view = where they came from
          elseif (($first[$v]['s'] ?? '') === 'Direct / WhatsApp' && ($r['s'] ?? '') !== 'Direct / WhatsApp') $first[$v]['s'] = $r['s'];
          if ($i === 0 && $r['t'] > $now - 300) $live[$v] = 1;
        } elseif ($r['e'] === 'form') $form[$v] = 1;
        elseif ($r['e'] === 'pay') $pay[$v] = 1;
      }
      if ($h) fclose($h);
    }
    foreach ($first as $r) {
      $s = $r['s'] ?? 'Direct / WhatsApp'; $src[$s] = ($src[$s] ?? 0) + 1;
      $d = $r['d'] ?? 'Computer'; $dev[$d] = ($dev[$d] ?? 0) + 1;
      if (!empty($r['c'])) $cty[$r['c']] = ($cty[$r['c']] ?? 0) + 1;
    }
    $daily[] = ['day' => $day, 'visitors' => count($vis), 'views' => $views];
    $tot['visitors'] += count($vis); $tot['views'] += $views; $tot['form'] += count($form); $tot['pay'] += count($pay);
  }
  arsort($src); arsort($dev); arsort($cty);
  $pl = [];
  foreach ($pages as $p => $x) $pl[] = ['page' => STATS_PAGES[$p] ?? 'Other', 'path' => $p, 'views' => $x['views'], 'visitors' => count($x['vis'])];
  usort($pl, fn($a, $b) => $b['views'] <=> $a['views']);
  $pairs = fn($m) => array_map(fn($k, $v) => ['name' => (string)$k, 'n' => $v], array_keys($m), array_values($m));
  return ['ok' => true, 'days' => $days, 'totals' => $tot + ['live' => count($live)], 'daily' => $daily,
          'sources' => array_slice($pairs($src), 0, 12), 'pages' => array_slice($pl, 0, 10), 'devices' => $pairs($dev), 'countries' => array_slice($pairs($cty), 0, 8)];
}
