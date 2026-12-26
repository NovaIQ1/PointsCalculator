<?php
/** عرض صورة العضو أو بطاقته (للمصرّح لهم فقط) */
$m = q_row('SELECT id, membership_no, photo, card_file FROM members WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
$type = ($_GET['type'] ?? '') === 'card' ? 'card' : 'photo';
$file = '';
if ($m) {
    $file = $type === 'card'
        ? ($m['card_file'] ? STORAGE . '/cards/' . basename($m['card_file']) : '')
        : ($m['photo'] ? STORAGE . '/photos/' . basename($m['photo']) : '');
}
if (!$file || !is_file($file)) {
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="#EEE9F3"/><circle cx="20" cy="15" r="7" fill="#C9BCD8"/><path d="M6 38a14 14 0 0 1 28 0" fill="#C9BCD8"/></svg>';
    exit;
}
$mime = (getimagesize($file)['mime'] ?? 'image/jpeg');
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, max-age=300');
if (!empty($_GET['dl'])) {
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    header('Content-Disposition: attachment; filename="' . $type . '-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $m['membership_no']) . '.' . $ext . '"');
}
readfile($file);
