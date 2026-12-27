<?php
/** خريطة الموقع لمحركات البحث */
header('Content-Type: application/xml; charset=utf-8');
$x = fn($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
// صفحة سجل الأعضاء مستثناة عمداً (صفحة مخفية)
$urls = [[url(), date('Y-m-d')], [url('privileges'), null], [url('conditions'), null], [url('join'), null], [url('about'), null], [url('articles'), null], [url('contact'), null]];
foreach (categories() as $c) {
    $urls[] = [category_url($c['slug']), null];
}
foreach (q_all('SELECT p.slug, p.updated_at FROM posts p WHERE ' . POST_PUBLIC . ' ORDER BY p.published_at DESC LIMIT 5000') as $p) {
    $urls[] = [post_url($p), substr($p['updated_at'], 0, 10)];
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$u, $mod]) {
    echo '  <url><loc>' . $x(full_url($u)) . '</loc>' . ($mod ? '<lastmod>' . $mod . '</lastmod>' : '') . "</url>\n";
}
echo '</urlset>';
