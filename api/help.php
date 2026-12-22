<?php
/* "Message the Dearest team" from Dearie: a visitor leaves their email and a message, the owner gets it by email
   (Reply-To set to the visitor, so hitting Reply answers them) plus a push, and the visitor gets a short confirmation.
   Kept privately in private/help/. The confirmation never repeats the message, so this can't be used to send text to others. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/stats.php';
header('Cache-Control: no-store');
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('POST only', 405);
if ($origin !== '' && $origin !== SITE && !cfg('mock')) fail('Not allowed', 403);
if (stats_is_bot(substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300)) && !cfg('mock')) fail('Not allowed', 403);
$in = json_decode((string)file_get_contents('php://input', false, null, 0, 16384), true);
if (!is_array($in)) fail('Bad request');
if (trim((string)($in['website'] ?? '')) !== '') json_out(['ok' => true]);   // honeypot: bots fill every field
rate_limit('help', 5, 3600, 'You\'ve sent a few messages already. We\'ll reply soon, or email hello@fromdearest.tech.');

$email = trim((string)($in['email'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) fail('Please enter a valid email so we can reply.');
$msg = trim(mb_substr(strip_tags((string)($in['message'] ?? '')), 0, 1500));
if (mb_strlen($msg) < 5) fail('Please write a few words about what you need help with.');
$phone = preg_replace('/[^\d+ ]/', '', mb_substr((string)($in['phone'] ?? ''), 0, 20));
$name = clean((string)($in['name'] ?? ''), 60);
$occ = in_array($in['occ'] ?? '', OCCASIONS, true) ? $in['occ'] : '';
$at = isset(JOURNEY_STEPS[$in['at'] ?? '']) ? JOURNEY_STEPS[$in['at']] : '';
$page = preg_replace('#[^\w/\-.]#', '', mb_substr((string)($in['page'] ?? ''), 0, 80));

$d = priv_dir() . '/help'; if (!is_dir($d)) @mkdir($d, 0700, true);
$id = date('ymd-His') . '-' . bin2hex(random_bytes(3));
$rec = ['id' => $id, 'at' => time(), 'email' => $email, 'phone' => $phone, 'name' => $name, 'occ' => $occ, 'step' => $at, 'page' => $page, 'message' => $msg];
file_put_contents("$d/$id.json", json_encode($rec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX); @chmod("$d/$id.json", 0600);

$who = $name !== '' ? $name : mask_email($email);
$card = ['Email' => '<a href="mailto:' . h($email) . '">' . h($email) . '</a>'];
if ($phone !== '') { $wa = preg_replace('/\D/', '', $phone); if (strlen($wa) === 10) $wa = '91' . $wa; $card['WhatsApp'] = '<a href="https://wa.me/' . $wa . '">' . h($phone) . '</a>'; }
if ($occ !== '' || $at !== '') $card['On the form'] = h(trim($occ . ($at !== '' ? ' · was on "' . $at . '"' : ''), ' ·'));
if ($page !== '') $card['Page'] = h($page);
$GLOBALS['MAIL_REPLY_TO'] = $email;
notify_owner('💬 Help request from ' . $who, mail_layout('Someone needs help',
  '<p style="margin:0">Sent from Dearie on the website. <b>Just hit Reply</b> to answer them by email.</p>', '', '',
  ['kicker' => 'Dearie · help request', 'owner' => true, 'card' => $card, 'quote' => h($msg), 'pre' => mb_substr($msg, 0, 90)]),
  $who . ': ' . mb_substr($msg, 0, 100));
unset($GLOBALS['MAIL_REPLY_TO']);

send_mail($email, 'We got your message 💌', mail_layout('Thanks' . ($name !== '' ? ', ' . h(first_name($name)) : '') . '!',
  '<p style="margin:0 0 10px">Your message reached the Dearest team. We\'ll reply to this email address, usually within a few hours.</p>'
  . '<p style="margin:0">Your progress on the form is saved, so you can pick up right where you left off.</p>',
  'Back to my page', SITE . '/#brief', ['kicker' => 'Message received', 'hero' => 'envelope', 'pre' => 'We\'ll reply to you by email soon.']));
json_out(['ok' => true]);
