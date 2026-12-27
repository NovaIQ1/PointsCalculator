<?php
/**
 * نقطة البداية المشتركة لكل الصفحات.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('STORAGE', APP_ROOT . '/storage');
define('UPLOADS', APP_ROOT . '/uploads');

$GLOBALS['__config'] = require APP_ROOT . '/config.php';

function config(string $key, $default = null)
{
    $value = $GLOBALS['__config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

date_default_timezone_set((string) config('timezone', 'Asia/Baghdad'));
mb_internal_encoding('UTF-8');

if (config('debug')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
}

foreach (['helpers', 'db', 'auth', 'content', 'fields', 'sanitize', 'foundation'] as $lib) {
    require_once __DIR__ . "/lib/{$lib}.php";
}

if (session_status() !== PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
    session_name('MQSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_path() . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    $msg = config('debug') ? '<pre dir="ltr" style="text-align:left;white-space:pre-wrap">' . htmlspecialchars((string) $e) . '</pre>' : '';
    echo '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><title>خطأ</title>'
        . '<body style="font-family:Tahoma,sans-serif;padding:40px;color:#222"><h1>حدث خطأ غير متوقع</h1>'
        . '<p>نعتذر، حاول مرة أخرى بعد قليل.</p>' . $msg . '</body></html>';
});

if (!defined('APP_INSTALLING') && !is_file(STORAGE . '/installed.lock')) {
    header('Location: ' . base_path() . '/install.php');
    exit;
}

if (!defined('APP_INSTALLING')) {
    schema_upgrade();
}
