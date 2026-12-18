<?php
/* Step 2 of checkout: the browser sends Razorpay's success response; we check the signature and confirm. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST', 405);
rate_limit('verify', 30, 600);
$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
$ref = (string)($in['ref'] ?? ''); $oid = (string)($in['razorpay_order_id'] ?? '');
$pid = (string)($in['razorpay_payment_id'] ?? ''); $sig = (string)($in['razorpay_signature'] ?? '');
$o = load_order($ref);
if (!$o) fail('Order not found', 404);
$known = ($o['rzp_order_id'] ?? '') === $oid || in_array($oid, array_column($o['revisions'] ?? [], 'rzp_order_id'), true);
if (!$known || !rzp_signature_ok($oid, $pid, $sig)) fail('We could not verify this payment. If money was deducted, reply to our email and we will sort it out.', 400);
try { $o = mark_paid($ref, $oid, $pid); } catch (RuntimeException $e) { fail('Something went wrong. Please contact us.', 500); }
json_out(['ok' => true, 'ref' => $ref, 'url' => SITE . '/' . $o['slug'] . '/', 'email' => $o['email']]);
