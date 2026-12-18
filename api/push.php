<?php
/* Web Push (RFC 8030 + 8291 aes128gcm + 8292 VAPID) in plain PHP: no libraries needed.
   Keys and device subscriptions live in ../private (outside the website). */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

function b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64u_dec(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4)); }
function ec_pub_raw(array $d): string { return "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT); }
function ec_pub_pem(string $raw65): string {
  $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw65;
  return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/* VAPID key pair, made once and kept privately */
function vapid(): array {
  $f = priv_dir() . '/vapid.json';
  if (is_file($f) && ($v = json_decode((string)file_get_contents($f), true)) && !empty($v['pem'])) return $v;
  $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
  openssl_pkey_export($k, $pem);
  $v = ['pem' => $pem, 'public' => b64u(ec_pub_raw(openssl_pkey_get_details($k)))];
  file_put_contents($f, json_encode($v), LOCK_EX); @chmod($f, 0600);
  return $v;
}
function der_to_raw_sig(string $der): string {   // ECDSA DER -> 64-byte r||s
  $o = 3; $o += ord($der[1]) > 0x80 ? ord($der[1]) - 0x80 : 0;
  $rl = ord($der[$o]); $r = substr($der, $o + 1, $rl); $o += 1 + $rl + 1;
  $sl = ord($der[$o]); $s = substr($der, $o + 1, $sl);
  $fix = fn($x) => str_pad(ltrim($x, "\0"), 32, "\0", STR_PAD_LEFT);
  return $fix($r) . $fix($s);
}
function vapid_header(string $endpoint): string {
  $v = vapid(); $u = parse_url($endpoint);
  $h = b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
  $c = b64u(json_encode(['aud' => $u['scheme'] . '://' . $u['host'], 'exp' => time() + 12 * 3600, 'sub' => 'mailto:' . (string)cfg('mail_from', 'hello@fromdearest.tech')]));
  openssl_sign("$h.$c", $sig, openssl_pkey_get_private($v['pem']), OPENSSL_ALGO_SHA256);
  return 'vapid t=' . "$h.$c." . b64u(der_to_raw_sig($sig)) . ', k=' . $v['public'];
}
/* Encrypt one message for one device (aes128gcm) */
function push_encrypt(string $payload, string $uaPub, string $auth): string {
  $eph = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
  $asPub = ec_pub_raw(openssl_pkey_get_details($eph));
  $shared = openssl_pkey_derive(openssl_pkey_get_public(ec_pub_pem($uaPub)), $eph, 32);
  if ($shared === false) throw new RuntimeException('key agreement failed');
  $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPub . $asPub, $auth);
  $salt = random_bytes(16);
  $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
  $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
  $ct = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
  return $salt . pack('N', 4096) . chr(65) . $asPub . $ct . $tag;
}

/* Devices that turned notifications on */
function push_subs(): array { $f = priv_dir() . '/push.json'; return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : []; }
function push_save(array $subs): void { $f = priv_dir() . '/push.json'; file_put_contents("$f.tmp", json_encode(array_values($subs)), LOCK_EX); rename("$f.tmp", $f); @chmod($f, 0600); }

/* Send to every device; removes devices the push service says are gone. Returns [sent, failed]. */
function push_all(string $title, string $body, string $url = '/admin/', string $tag = 'dearest'): array {
  $subs = push_subs(); if (!$subs) return [0, 0];
  $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url, 'tag' => $tag], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  $ok = 0; $bad = 0; $keep = [];
  foreach ($subs as $s) {
    try {
      $data = push_encrypt($payload, b64u_dec($s['keys']['p256dh']), b64u_dec($s['keys']['auth']));
      $ch = curl_init($s['endpoint']);
      curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $data, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: 86400', 'Urgency: high', 'Authorization: ' . vapid_header($s['endpoint'])]]);
      $resp = (string)curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $cerr = curl_error($ch); curl_close($ch);
      if ($code === 404 || $code === 410) { $bad++; continue; }          // device unsubscribed: forget it
      if ($code >= 200 && $code < 300) { $ok++; $s['last_ok'] = time(); } else { $bad++; $s['last_err'] = $code . ' ' . substr(trim($cerr . ' ' . preg_replace('/\s+/', ' ', strip_tags($resp))), 0, 120); error_log('push ' . $s['last_err']); }
    } catch (Throwable $e) { $bad++; $s['last_err'] = substr($e->getMessage(), 0, 80); }
    $keep[] = $s;
  }
  push_save($keep);
  return [$ok, $bad];
}
