<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('STORAGE', APP_ROOT . '/storage');

$GLOBALS['config'] = require APP_ROOT . '/config.php';

date_default_timezone_set(config('timezone', 'Asia/Baghdad'));
mb_internal_encoding('UTF-8');

if (config('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/fields.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('IREASESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_url() . '/',
        'httponly' => true,
        'secure'   => is_https(),
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (!defined('IREA_INSTALLER') && !is_file(STORAGE . '/installed.lock')) {
    redirect('install.php');
}

function config(string $key, $default = null)
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}
