<?php
/** عرض صورة العضو أو هويته أو مستمسكاته (للمصرّح لهم فقط) */
require_once APP_ROOT . '/app/lib/members.php';

$m = q_row('SELECT id, membership_no, photo, card_file, data FROM members WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
$type = in_array($_GET['type'] ?? '', ['card', 'doc'], true) ? $_GET['type'] : 'photo';
$field = (string) ($_GET['field'] ?? '');
$file = '';
if ($m) {
    if ($type === 'card') {
        $file = $m['card_file'] ? STORAGE . '/cards/' . basename($m['card_file']) : '';
    } elseif ($type === 'doc') {
        $data = json_decode($m['data'], true) ?: [];
        $allowed = array_column(membership_file_fields(), 'name');
        if (in_array($field, $allowed, true) && !empty($data[$field])) {
            $file = member_doc_path((string) $data[$field]);
        }
    } else {
        $file = $m['photo'] ? STORAGE . '/photos/' . basename($m['photo']) : '';
    }
}
header('X-Content-Type-Options: nosniff');
if (!$file || !is_file($file)) {
    if ($type === 'doc') {
        abort(404, 'الملف غير موجود.');
    }
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="#E6F0E7"/><circle cx="20" cy="15" r="7" fill="#B9D3BD"/><path d="M6 38a14 14 0 0 1 28 0" fill="#B9D3BD"/></svg>';
    exit;
}
$isPdf = strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'pdf';
$mime = $isPdf ? 'application/pdf' : (getimagesize($file)['mime'] ?? 'image/jpeg');
if (!$isPdf && !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    $mime = 'application/octet-stream';
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, max-age=300');
$base = ($type === 'doc' ? $field : $type) . '-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $m['membership_no']) . '.' . pathinfo($file, PATHINFO_EXTENSION);
header('Content-Disposition: ' . (!empty($_GET['dl']) ? 'attachment' : 'inline') . '; filename="' . $base . '"');
readfile($file);
