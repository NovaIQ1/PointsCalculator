<?php
/**
 * الواجهة العامة — كل الطلبات تمر من هنا وتوجَّه للصفحة المناسبة.
 */
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    // خادم PHP المدمج (للتطوير): تقديم الملفات الثابتة مباشرة وحجب المجلدات الخاصة
    $uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (preg_match('#^/(app|storage|tools)(/|$)|^/(config\.php|database\.sql|README\.md)$|^/\.#', $uri)) {
        http_response_code(404);
        exit('Not found');
    }
    if ($uri !== '/' && is_file(__DIR__ . $uri) && !str_ends_with($uri, '/index.php')) {
        return false;
    }
    // مجلد فيه index.php خاص به (مثل /admin/) يُشغَّل مباشرة
    $target = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if ($target && $target !== __FILE__ && str_ends_with($target, '.php') && str_starts_with($target, __DIR__)) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/lib/site.php';

$routes = [
    ''                                   => 'home',
    'privileges'                         => 'privileges',
    'conditions'                         => 'conditions',
    'about'                              => 'about',
    'contact'                            => 'contact',
    'articles'                           => 'archive',
    'search'                             => 'archive',
    'category/(?<cat>[^/]+)'             => 'archive',
    'author/(?<author>[^/]+)'            => 'archive',
    'article/(?<slug>[^/]+)'             => 'post',
    'join'                               => 'join',
    'join/done/(?<token>[a-f0-9]{40})'   => 'join-done',
    'card/(?<token>[a-f0-9]{40})'        => 'card',
    'verify'                             => 'verify',
    'v/(?<vno>[A-Za-z0-9\-]{1,40})/(?<vcode>[A-Za-z0-9]{8})' => 'verify',
    'feed'                               => 'feed',
    'sitemap.xml'                        => 'sitemap',
];
// صفحة سجل الأعضاء المخفية (رابطها يُغيَّر من الإعدادات) — لا تظهر في القوائم ولا لمحركات البحث
if (opt('registry_enabled') === '1') {
    $routes[preg_quote(registry_slug(), '#')] = 'registry';
}

$path = route_path();
$params = [];
$page = null;
foreach ($routes as $pattern => $target) {
    if (preg_match('#^' . $pattern . '$#u', $path, $m)) {
        $page = $target;
        $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
        break;
    }
}

if ($page === null) {
    // روابط الموقع السابق للمؤسسة
    $legacy = ['mb25' => registry_slug(), 'mb4' => registry_slug(), 'mb2026' => registry_slug(), 'elementor-2300' => 'join',
        'التسجيل' => 'join', 'contact-us' => 'contact', 'about-us' => 'about'];
    if (isset($legacy[$path]) && ($legacy[$path] !== registry_slug() || opt('registry_enabled') === '1')) {
        redirect(url($legacy[$path]), 301);
    }
    abort(404);
}
require __DIR__ . '/app/pages/site/' . $page . '.php';
