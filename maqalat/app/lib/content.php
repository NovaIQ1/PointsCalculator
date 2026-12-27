<?php
/**
 * المقالات والأقسام والكتّاب: الاستعلامات وروابطها وطريقة عرضها.
 */

/** المقال يظهر للزوار إذا كان منشوراً وحلّ موعد نشره (يدعم الجدولة) */
const POST_PUBLIC = "p.status = 'published' AND p.published_at <= NOW()";

function post_select(): string
{
    return 'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, c.color AS cat_color,
                   u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar, u.bio AS author_bio
            FROM posts p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN users u ON u.id = p.author_id';
}

function public_posts(string $where = '', array $params = [], int $limit = 10, int $offset = 0, string $order = 'p.published_at DESC, p.id DESC'): array
{
    $sql = post_select() . ' WHERE ' . POST_PUBLIC . ($where ? " AND ({$where})" : '')
        . " ORDER BY {$order} LIMIT " . max(1, $limit) . ' OFFSET ' . max(0, $offset);
    return q_all($sql, $params);
}

function count_public_posts(string $where = '', array $params = []): int
{
    return (int) q_value('SELECT COUNT(*) FROM posts p WHERE ' . POST_PUBLIC . ($where ? " AND ({$where})" : ''), $params);
}

/** كل الأقسام مع عدد مقالاتها المنشورة */
function categories(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = q_all('SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND ' . POST_PUBLIC . ') AS posts_count
                        FROM categories c ORDER BY c.sort_order, c.name');
    }
    return $cache;
}

/* ---------- الروابط ---------- */

function post_url(array $p): string
{
    return url('article/' . rawurlencode($p['slug']));
}

function category_url(string $slug, array $query = []): string
{
    return url('category/' . rawurlencode($slug), $query);
}

function author_url(string $username, array $query = []): string
{
    return url('author/' . rawurlencode($username), $query);
}

/* ---------- المحتوى ---------- */

function reading_minutes(string $html): int
{
    $words = count(preg_split('/\s+/u', trim(strip_tags($html)), -1, PREG_SPLIT_NO_EMPTY));
    return max(1, (int) round($words / 200));
}

/**
 * يضيف معرّفات للعناوين الفرعية ويبني فهرس المقال.
 * @return array{0:string,1:array} [المحتوى بعد التعديل, عناصر الفهرس]
 */
function build_toc(string $html): array
{
    $toc = [];
    $i = 0;
    $html = preg_replace_callback('#<h([23])>(.*?)</h\1>#su', function ($m) use (&$toc, &$i) {
        $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'));
        if ($text === '') {
            return $m[0];
        }
        $id = 'sec-' . (++$i);
        $toc[] = ['id' => $id, 'level' => (int) $m[1], 'text' => $text];
        return '<h' . $m[1] . ' id="' . $id . '">' . $m[2] . '</h' . $m[1] . '>';
    }, $html);
    return [$html, $toc];
}

/** حالة المقال كنص وصنف CSS */
function post_status(array $p): array
{
    if ($p['status'] === 'published') {
        return strtotime((string) $p['published_at']) > time() ? ['مجدول', 'scheduled'] : ['منشور', 'published'];
    }
    return $p['status'] === 'pending' ? ['بانتظار المراجعة', 'pending'] : ['مسودة', 'draft'];
}

/* ---------- العرض ---------- */

function initial(string $name): string
{
    $name = trim(preg_replace('/^(د\.|أ\.|م\.)\s*/u', '', trim($name)));
    return mb_substr($name !== '' ? $name : '؟', 0, 1);
}

function avatar_html(?string $name, ?string $avatar, string $class = ''): string
{
    if ($avatar) {
        return '<img class="avatar ' . e($class) . '" src="' . e(upload_url($avatar)) . '" alt="" loading="lazy">';
    }
    $hue = abs(crc32((string) $name)) % 360;
    return '<span class="avatar avatar-letter ' . e($class) . '" style="--h:' . $hue . '" aria-hidden="true">' . e(initial((string) $name)) . '</span>';
}

/** صورة المقال أو بديل ملوّن بلون القسم */
function post_cover(array $p, string $class = '', bool $lazy = true): string
{
    $color = $p['cat_color'] ?: '#1F7A35';
    if (!empty($p['cover'])) {
        return '<div class="cover ' . e($class) . '" style="--c:' . e($color) . '"><img src="' . e(upload_url($p['cover'])) . '" alt=""' . ($lazy ? ' loading="lazy"' : '') . '></div>';
    }
    return '<div class="cover cover-empty ' . e($class) . '" style="--c:' . e($color) . '"><span>' . e($p['cat_name'] ?: '“') . '</span></div>';
}

function category_pill(array $p, bool $link = true): string
{
    if (empty($p['cat_name'])) {
        return '';
    }
    $style = ' style="--c:' . e($p['cat_color'] ?: '#1F7A35') . '"';
    return $link
        ? '<a class="pill" href="' . e(category_url($p['cat_slug'])) . '"' . $style . '>' . e($p['cat_name']) . '</a>'
        : '<span class="pill"' . $style . '>' . e($p['cat_name']) . '</span>';
}

function post_meta(array $p, bool $withAuthor = true): string
{
    $parts = [];
    if ($withAuthor && !empty($p['author_name'])) {
        $parts[] = '<a class="meta-author" href="' . e(author_url($p['author_username'])) . '">' . e($p['author_name']) . '</a>';
    }
    $parts[] = '<time datetime="' . e(date('c', strtotime((string) $p['published_at']))) . '">' . e(ar_date($p['published_at'])) . '</time>';
    $parts[] = '<span>' . (int) $p['reading_minutes'] . ' د قراءة</span>';
    return '<div class="meta">' . implode('<span class="dot" aria-hidden="true">·</span>', $parts) . '</div>';
}
