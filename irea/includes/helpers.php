<?php

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

/** المسار الأساسي للموقع (بدون / في النهاية) */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configured = config('base_url');
    if ($configured !== null) {
        return $base = rtrim($configured, '/');
    }
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $appRoot = realpath(APP_ROOT) ?: APP_ROOT;
    if ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) {
        $base = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
    } else {
        // احتياط: استنتاج من SCRIPT_NAME
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $base = preg_replace('#/(admin/)?[^/]*$#', '', $script);
    }
    return $base = rtrim((string) $base, '/');
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function full_url(string $path = ''): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https://' : 'http://') . $host . url($path);
}

function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function upload_url(?string $path): string
{
    return $path ? url('uploads/' . ltrim($path, '/')) : '';
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function random_token(int $bytes = 20): string
{
    return bin2hex(random_bytes($bytes));
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = random_token(32);
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('انتهت صلاحية الجلسة، يرجى تحديث الصفحة والمحاولة مجدداً.');
    }
}

/* ---------- رسائل التنبيه ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function render_flashes(): string
{
    $html = '';
    foreach ($_SESSION['_flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . '">' . e($f['message']) . '</div>';
    }
    unset($_SESSION['_flash']);
    return $html;
}

/* ---------- تواريخ وأرقام ---------- */

const AR_MONTHS = [1 => 'كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];

function ar_date(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    $out = date('j', $ts) . ' ' . AR_MONTHS[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ' — ' . date('H:i', $ts);
    }
    return $out;
}

function str_excerpt(?string $html, int $len = 180): string
{
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8')));
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
}

/* ---------- ترقيم الصفحات ---------- */

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'limit' => $perPage, 'total' => $total];
}

function pagination_links(array $p, array $query = []): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pagination">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        if ($i > 2 && $i < $p['pages'] - 1 && abs($i - $p['page']) > 2) {
            if (!str_ends_with($html, '…</span>')) {
                $html .= '<span class="dots">…</span>';
            }
            continue;
        }
        $qs = http_build_query(array_merge($query, ['page' => $i]));
        $html .= $i === $p['page']
            ? '<span class="current">' . $i . '</span>'
            : '<a href="?' . e($qs) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

/* ---------- رفع الصور ---------- */

/**
 * يتحقق من الصورة ويعيد ترميزها (يزيل أي محتوى خبيث) ويحفظها.
 * يعيد اسم الملف النسبي أو يرمي استثناء برسالة عربية.
 */
function save_uploaded_image(array $file, string $dir, int $maxSide = 1600, int $maxBytes = 5_000_000): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('تعذّر رفع الصورة.');
    }
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('حجم الصورة كبير جداً (الحد الأقصى ' . round($maxBytes / 1_000_000) . ' ميغابايت).');
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];
    if (!$info || !in_array($info[2], $allowed, true)) {
        throw new RuntimeException('صيغة الصورة غير مدعومة. المسموح: JPG, PNG, WEBP.');
    }
    $src = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
    if (!$src) {
        throw new RuntimeException('ملف الصورة تالف.');
    }
    $src = fix_orientation($src, $file['tmp_name'], $info[2]);
    $w = imagesx($src);
    $h = imagesy($src);
    $scale = min(1, $maxSide / max($w, $h));
    $nw = (int) round($w * $scale);
    $nh = (int) round($h * $scale);
    $dst = imagecreatetruecolor($nw, $nh);
    $keepAlpha = in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true);
    if ($keepAlpha) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $absDir = rtrim($dir, '/');
    if (!is_dir($absDir)) {
        mkdir($absDir, 0775, true);
    }
    $name = date('Ym') . '-' . random_token(10) . ($keepAlpha ? '.png' : '.jpg');
    $ok = $keepAlpha ? imagepng($dst, "$absDir/$name", 7) : imagejpeg($dst, "$absDir/$name", 86);
    imagedestroy($src);
    imagedestroy($dst);
    if (!$ok) {
        throw new RuntimeException('تعذّر حفظ الصورة على الخادم، تحقق من صلاحيات المجلد.');
    }
    return $name;
}

function fix_orientation($img, string $path, int $type)
{
    if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($path);
    $o = (int) ($exif['Orientation'] ?? 1);
    $map = [3 => 180, 6 => -90, 8 => 90];
    if (isset($map[$o])) {
        $rotated = imagerotate($img, $map[$o], 0);
        if ($rotated) {
            imagedestroy($img);
            return $rotated;
        }
    }
    return $img;
}

/* ---------- الواجهة ---------- */

function site_name(): string
{
    return setting('site_name', 'منصة المقالات');
}

function article_categories(): array
{
    $raw = setting('article_categories', DEFAULT_CATEGORIES);
    return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $raw))));
}

function nl2p(?string $text): string
{
    $parts = array_filter(array_map('trim', preg_split('/\r?\n\s*\r?\n/', (string) $text)));
    return implode('', array_map(fn($p) => '<p>' . nl2br(e($p)) . '</p>', $parts));
}

const DEFAULT_CATEGORIES = "رأي\nثقافة وفكر\nمجتمع\nعلوم وتقنية\nاقتصاد\nأدب وفنون";
const AR_WEEKDAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

function site_tagline(): string
{
    return setting('tagline', 'مقالات وآراء ودراسات بأقلام نخبة من الكتّاب');
}

function ar_today(): string
{
    return AR_WEEKDAYS[(int) date('w')] . '، ' . ar_date(date('Y-m-d'));
}

/** وقت القراءة التقريبي بالدقائق */
function reading_time(?string $html): int
{
    $words = count(preg_split('/\s+/u', trim(strip_tags((string) $html)), -1, PREG_SPLIT_NO_EMPTY));
    return max(1, (int) round($words / 200));
}

function article_url(array $a): string
{
    return url('article.php?id=' . (int) $a['id']);
}

function author_url(?int $id): string
{
    return url('articles.php?author=' . (int) $id);
}

/** صورة المقال أو بديل نصي أنيق باسم التصنيف */
function article_thumb(array $a, string $class = 'thumb', bool $lazy = true): string
{
    if (!empty($a['cover_image'])) {
        return '<div class="' . e($class) . '"><img src="' . e(upload_url('articles/' . $a['cover_image'])) . '" alt=""' . ($lazy ? ' loading="lazy"' : '') . '></div>';
    }
    return '<div class="' . e($class) . ' thumb-empty"><span>' . e($a['category'] ?: site_name()) . '</span></div>';
}

/** سطر الكاتب والتاريخ */
function byline(array $a, bool $withTime = true): string
{
    $parts = [];
    if (!empty($a['author'])) {
        $parts[] = '<span class="by">' . e($a['author']) . '</span>';
    }
    $parts[] = '<time datetime="' . e(date('c', strtotime($a['published_at'] ?? $a['created_at']))) . '">' . e(ar_date($a['published_at'] ?? $a['created_at'])) . '</time>';
    if ($withTime && isset($a['body'])) {
        $parts[] = '<span>' . reading_time($a['body']) . ' د قراءة</span>';
    }
    return '<div class="byline">' . implode('<i aria-hidden="true">·</i>', $parts) . '</div>';
}

function initial(string $name): string
{
    return mb_substr(trim($name), 0, 1);
}
