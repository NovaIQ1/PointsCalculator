<?php
/**
 * يعرض الملفات الخاصة (البطاقات والصور الشخصية) — محمية ولا يمكن الوصول لها مباشرة.
 * العضو يصل عبر رمز سري (token)، والإدارة عبر معرّف العضو.
 */
require __DIR__ . '/includes/bootstrap.php';

$type = $_GET['type'] ?? 'card';
if (!in_array($type, ['card', 'photo'], true)) {
    http_response_code(400);
    exit;
}

$member = null;
if (!empty($_GET['t']) && preg_match('/^[a-f0-9]{40}$/', (string) $_GET['t'])) {
    $member = q('SELECT * FROM members WHERE token = ?', [$_GET['t']])->fetch();
} elseif (!empty($_GET['id']) && can('members')) {
    $member = q('SELECT * FROM members WHERE id = ?', [(int) $_GET['id']])->fetch();
}
if (!$member) {
    http_response_code(404);
    exit('غير موجود');
}

$file = $type === 'card' ? STORAGE . '/cards/' . basename((string) $member['card_file']) : STORAGE . '/photos/' . basename((string) $member['photo']);
if (!$member[$type === 'card' ? 'card_file' : 'photo'] || !is_file($file)) {
    http_response_code(404);
    exit('غير موجود');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, max-age=300');
if (!empty($_GET['dl'])) {
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    $name = ($type === 'card' ? 'card-' : 'photo-') . $member['membership_no'] . '.' . $ext;
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9\-.]/', '', $name) . '"');
}
readfile($file);
