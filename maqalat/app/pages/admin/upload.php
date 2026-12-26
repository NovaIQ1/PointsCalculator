<?php
/** رفع صورة من داخل محرر المقالات (AJAX) */
if (!is_post()) {
    json_out(['error' => 'طريقة غير مسموحة'], 405);
}
$sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_token'] ?? '';
if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
    json_out(['error' => 'انتهت صلاحية الصفحة، أعد تحميلها.'], 419);
}
try {
    $path = store_public_image($_FILES['image'] ?? [], 'posts', 1600);
    json_out(['url' => upload_url($path)]);
} catch (RuntimeException $e) {
    json_out(['error' => $e->getMessage()], 422);
}
