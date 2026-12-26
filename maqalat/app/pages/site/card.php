<?php
/** صورة بطاقة العضوية (برابط خاص بكل عضو) */
$m = q_row('SELECT membership_no, card_file FROM members WHERE token = ?', [$params['token']]);
$file = $m && $m['card_file'] ? STORAGE . '/cards/' . basename($m['card_file']) : '';
if (!$file || !is_file($file)) {
    abort(404);
}
header('Content-Type: image/png');
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-cache');
header('X-Robots-Tag: noindex');
if (!empty($_GET['dl'])) {
    header('Content-Disposition: attachment; filename="card-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $m['membership_no']) . '.png"');
}
readfile($file);
