<?php
/** رفع صور داخل محتوى المقال (من المحرر) — يعيد JSON */
require dirname(__DIR__) . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if (!can('articles') || !is_post()) {
    http_response_code(403);
    exit(json_encode(['error' => 'غير مصرح']));
}
csrf_check();
try {
    $name = save_uploaded_image($_FILES['image'] ?? [], APP_ROOT . '/uploads/articles', 1600);
    echo json_encode(['url' => upload_url('articles/' . $name)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (RuntimeException $ex) {
    http_response_code(422);
    echo json_encode(['error' => $ex->getMessage()], JSON_UNESCAPED_UNICODE);
}
