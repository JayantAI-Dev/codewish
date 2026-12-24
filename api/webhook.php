<?php
/* Razorpay webhook (event: payment.captured / order.paid). Confirms orders even if the customer closed the tab. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
$body = (string)file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';
$secret = (string)cfg('rzp_webhook_secret');
if ($secret === '' || !hash_equals(hash_hmac('sha256', $body, $secret), $sig)) fail('Bad signature', 401);
$e = json_decode($body, true) ?: [];
$pay = $e['payload']['payment']['entity'] ?? null;
if (!$pay || !in_array($e['event'] ?? '', ['payment.captured', 'order.paid'], true)) json_out(['ok' => true, 'ignored' => true]);
$o = find_by_rzp((string)($pay['order_id'] ?? ''));
if (!$o) { require_once __DIR__ . '/wishlib.php'; $wi = wish_find_by_rzp((string)($pay['order_id'] ?? ''));
  if ($wi) { try { wish_mark_paid($wi['ref'], (string)$pay['order_id'], (string)$pay['id']); } catch (RuntimeException $x) { fail('retry', 500); } json_out(['ok' => true]); } }
if (!$o && ($pay['notes']['kind'] ?? '') === 'dearie_pack') {   // ₹29 for 3 more Dearie Studio tries
  define('DZ_LIB_ONLY', true); require_once __DIR__ . '/design.php';
  dz_pack_paid((string)($pay['order_id'] ?? ''), (string)($pay['id'] ?? '')); json_out(['ok' => true]);
}
if ($o) { try { mark_paid($o['ref'], (string)$pay['order_id'], (string)$pay['id']); } catch (RuntimeException $x) { fail('retry', 500); } }
json_out(['ok' => true]);
