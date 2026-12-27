<?php
/**
 * لوحة التحكم — كل صفحات الإدارة تمر من هنا: admin/?p=posts
 */
declare(strict_types=1);
define('IN_ADMIN', true);

require dirname(__DIR__) . '/app/bootstrap.php';
require APP_ROOT . '/app/lib/site.php';
require APP_ROOT . '/app/lib/admin.php';

header('Cache-Control: no-store');

// الصفحة => الصلاحيات المطلوبة (أي واحدة منها تكفي). null = أي مستخدم مسجّل
$pages = [
    'dashboard'    => null,
    'login'        => false,
    'logout'       => null,
    'profile'      => null,
    'posts'        => ['posts.write'],
    'post-edit'    => ['posts.write'],
    'upload'       => ['posts.write'],
    'categories'   => ['categories'],
    'members'      => ['members.view'],
    'member'       => ['members.view'],
    'member-file'  => ['members.view'],
    'export'       => ['members.export'],
    'registry'     => ['members.manage'],
    'import'       => ['members.manage'],
    'pages'        => ['pages'],
    'documents'    => ['pages'],
    'card'         => ['admin'],
    'card-preview' => ['admin'],
    'users'        => ['admin'],
    'user-edit'    => ['admin'],
    'settings'     => ['admin'],
];

$p = (string) ($_GET['p'] ?? 'dashboard');
if (!array_key_exists($p, $pages)) {
    require_login();
    abort(404, 'الصفحة غير موجودة.');
}
if ($pages[$p] !== false) {
    $pages[$p] === null ? require_login() : require_perm(...$pages[$p]);
}
require APP_ROOT . '/app/pages/admin/' . $p . '.php';
