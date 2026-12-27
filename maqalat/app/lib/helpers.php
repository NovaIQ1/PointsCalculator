<?php
/**
 * دوال مساعدة عامة.
 */

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- الروابط ---------- */

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** المسار الأساسي للموقع على الخادم، مثل "" أو "/maqalat" */
function base_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    if ($cfg = config('base_url')) {
        return $path = rtrim((string) parse_url($cfg, PHP_URL_PATH), '/');
    }
    if (PHP_SAPI === 'cli-server') {
        return $path = ''; // خادم التطوير يعمل دائماً من جذر الموقع
    }
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $scriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: APP_ROOT . '/index.php';
    $relDir = str_replace('\\', '/', substr(dirname($scriptFile), strlen(APP_ROOT))); // "" أو "/admin"
    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    if ($relDir !== '' && str_ends_with($dir, $relDir)) {
        $dir = substr($dir, 0, -strlen($relDir));
    }
    return $path = rtrim($dir, '/');
}

function base_url(): string
{
    if ($cfg = config('base_url')) {
        return rtrim($cfg, '/');
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https' : 'http') . '://' . $host . base_path();
}

function pretty_urls(): bool
{
    $mode = config('pretty_urls', 'auto');
    if ($mode !== 'auto') {
        return (bool) $mode;
    }
    return PHP_SAPI === 'cli-server'
        || !empty($_SERVER['REWRITE_OK']) || !empty($_SERVER['REDIRECT_REWRITE_OK']);
}

/** رابط صفحة في الواجهة: url('article/slug', ['page' => 2]) */
function url(string $path = '', array $query = []): string
{
    $path = trim($path, '/');
    $query = array_filter($query, fn($v) => $v !== null && $v !== '');
    if (pretty_urls()) {
        $u = base_path() . '/' . $path;
    } else {
        $u = base_path() . '/' . ($path === '' ? '' : 'index.php');
        if ($path !== '') {
            $query = ['r' => rawurldecode($path)] + $query;
        }
    }
    return $u . ($query ? '?' . http_build_query($query) : '');
}

/** رابط صفحة في لوحة التحكم: admin_url('posts', ['status' => 'draft']) */
function admin_url(string $page = '', array $query = []): string
{
    $query = array_filter($query, fn($v) => $v !== null && $v !== '');
    if ($page !== '' && $page !== 'dashboard') {
        $query = ['p' => $page] + $query;
    }
    return base_path() . '/admin/' . ($query ? '?' . http_build_query($query) : '');
}

function full_url(string $relative): string
{
    return preg_match('#^https?://#', $relative) ? $relative : base_url() . substr($relative, strlen(base_path()));
}

function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return base_path() . '/assets/' . ltrim($path, '/') . $v;
}

function upload_url(?string $path): string
{
    return $path ? base_path() . '/uploads/' . ltrim($path, '/') : '';
}

/** المسار المطلوب في الواجهة (بعد إزالة المسار الأساسي) */
function route_path(): string
{
    if (isset($_GET['r'])) {
        return trim((string) $_GET['r'], '/');
    }
    $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $path = preg_replace('#^/index\.php#', '', $path);
    return trim($path, '/');
}

/* ---------- الطلبات ---------- */

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function random_token(int $bytes = 20): string
{
    return bin2hex(random_bytes($bytes));
}

function abort(int $code = 404, string $message = ''): never
{
    http_response_code($code);
    $GLOBALS['__abort'] = ['code' => $code, 'message' => $message];
    if (function_exists('render_error_page')) {
        render_error_page($code, $message);
    } else {
        echo e($message ?: 'خطأ ' . $code);
    }
    exit;
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------- الحماية ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = random_token(16);
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(419, 'انتهت صلاحية الصفحة، أعد تحميلها وحاول مرة أخرى.');
    }
}

/** تحديد عدد المحاولات لكل عنوان IP خلال فترة زمنية */
function throttle_too_many(string $action, int $max, int $minutes): bool
{
    q('DELETE FROM throttle WHERE created_at < NOW() - INTERVAL 1 DAY');
    $count = (int) q_value('SELECT COUNT(*) FROM throttle WHERE action = ? AND ip = ? AND created_at > NOW() - INTERVAL ? MINUTE', [$action, client_ip(), $minutes]);
    return $count >= $max;
}

function throttle_hit(string $action): void
{
    q('INSERT INTO throttle (action, ip) VALUES (?, ?)', [$action, client_ip()]);
}

function throttle_clear(string $action): void
{
    q('DELETE FROM throttle WHERE action = ? AND ip = ?', [$action, client_ip()]);
}

/* ---------- رسائل التنبيه ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes_html(): string
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    $html = '';
    foreach ($items as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . '" role="status">' . e($f['message']) . '</div>';
    }
    return $html;
}

/* ---------- التواريخ ---------- */

const AR_MONTHS = [1 => 'كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];
const AR_DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

function ar_date(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '';
    }
    $t = strtotime($datetime);
    $s = date('j', $t) . ' ' . AR_MONTHS[(int) date('n', $t)] . ' ' . date('Y', $t);
    if ($withTime) {
        $h = (int) date('G', $t);
        $s .= '، ' . (($h % 12) ?: 12) . ':' . date('i', $t) . ($h < 12 ? ' ص' : ' م');
    }
    return $s;
}

function ar_today(): string
{
    return AR_DAYS[(int) date('w')] . '، ' . ar_date(date('Y-m-d'));
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $diff = time() - strtotime($datetime);
    if ($diff < 0) {
        return ar_date($datetime, true);
    }
    if ($diff < 60) {
        return 'الآن';
    }
    $units = [[86400 * 30, null], [86400, ['يوم', 'يومين', 'أيام']], [3600, ['ساعة', 'ساعتين', 'ساعات']], [60, ['دقيقة', 'دقيقتين', 'دقائق']]];
    foreach ($units as [$sec, $words]) {
        if ($diff >= $sec) {
            if ($words === null) {
                return ar_date($datetime);
            }
            $n = intdiv($diff, $sec);
            return 'منذ ' . ($n === 1 ? $words[0] : ($n === 2 ? $words[1] : $n . ' ' . ($n <= 10 ? $words[2] : $words[0])));
        }
    }
    return 'الآن';
}

/* ---------- النصوص ---------- */

/** رابط نظيف يدعم العربية: "مقال عن الكتابة!" → "مقال-عن-الكتابة" */
function slugify(string $text, int $max = 80): string
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text); // التشكيل والتطويل
    $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', $text);
    $text = trim((string) $text, '-');
    if (mb_strlen($text) > $max) {
        $text = rtrim(mb_substr($text, 0, $max), '-');
    }
    return $text !== '' ? $text : 'post';
}

function unique_slug(string $table, string $text, int $ignoreId = 0): string
{
    $base = slugify($text);
    $slug = $base;
    $i = 2;
    while ((int) q_value("SELECT COUNT(*) FROM {$table} WHERE slug = ? AND id <> ?", [$slug, $ignoreId]) > 0) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

function str_excerpt(string $html, int $length = 180): string
{
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</h2>', '</h3>', '</li>'], ' ', $html)), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    $space = mb_strrpos($cut, ' ');
    return ($space > $length * 0.6 ? mb_substr($cut, 0, $space) : $cut) . '…';
}

function nl2p(string $text): string
{
    $parts = preg_split('/\n\s*\n/u', trim($text));
    return implode('', array_map(fn($p) => '<p>' . nl2br(e(trim($p))) . '</p>', array_filter($parts, fn($p) => trim($p) !== '')));
}

/** العدد مع المعدود: ar_count(3, ['مقال', 'مقالان', 'مقالات']) → «3 مقالات» */
function ar_count(int $n, array $forms): string
{
    [$one, $two, $few] = $forms;
    return match (true) {
        $n === 1 => $one . ' واحد' . (str_ends_with($one, 'ة') ? 'ة' : ''),
        $n === 2 => $two,
        $n >= 3 && $n <= 10 => ar_num($n) . ' ' . $few,
        default => ar_num($n) . ' ' . $one,
    };
}

const W_POSTS = ['مقال', 'مقالان', 'مقالات'];
const W_MINUTES = ['دقيقة', 'دقيقتان', 'دقائق'];

function ar_num(int|float $n): string
{
    return number_format($n, 0, '.', ',');
}

/* ---------- التصفّح بين الصفحات ---------- */

function paginate(int $total, int $perPage, ?int $page = null): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($pages, $page ?? (int) ($_GET['page'] ?? 1)));
    return ['total' => $total, 'per_page' => $perPage, 'page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage];
}

/** @param callable $link يستقبل رقم الصفحة ويعيد الرابط */
function pagination_html(array $p, callable $link): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="الصفحات">';
    if ($p['page'] > 1) {
        $html .= '<a class="page-link" href="' . e($link($p['page'] - 1)) . '" rel="prev">→ السابق</a>';
    }
    $start = max(1, $p['page'] - 2);
    $end = min($p['pages'], $p['page'] + 2);
    if ($start > 1) {
        $html .= '<a class="page-link" href="' . e($link(1)) . '">1</a>' . ($start > 2 ? '<span class="page-gap">…</span>' : '');
    }
    for ($i = $start; $i <= $end; $i++) {
        $html .= $i === $p['page']
            ? '<span class="page-link is-current" aria-current="page">' . $i . '</span>'
            : '<a class="page-link" href="' . e($link($i)) . '">' . $i . '</a>';
    }
    if ($end < $p['pages']) {
        $html .= ($end < $p['pages'] - 1 ? '<span class="page-gap">…</span>' : '') . '<a class="page-link" href="' . e($link($p['pages'])) . '">' . $p['pages'] . '</a>';
    }
    if ($p['page'] < $p['pages']) {
        $html .= '<a class="page-link" href="' . e($link($p['page'] + 1)) . '" rel="next">التالي ←</a>';
    }
    return $html . '</nav>';
}

/* ---------- الصور ---------- */

/**
 * يتحقق من الصورة المرفوعة ويعيد ترميزها (يزيل أي محتوى ضار) ويحفظها.
 * يعيد اسم الملف داخل المجلد.
 */
function save_uploaded_image(array $file, string $dir, int $maxSide = 1800, int $maxBytes = 6_000_000): string
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException(in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'حجم الصورة أكبر من المسموح على الخادم.' : 'تعذّر رفع الصورة.');
    }
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('حجم الصورة كبير جداً (الحد الأقصى ' . round($maxBytes / 1_000_000) . ' ميغابايت).');
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];
    if (!$info || !in_array($info[2], $allowed, true)) {
        throw new RuntimeException('صيغة الصورة غير مدعومة. المسموح: JPG و PNG و WEBP.');
    }
    if ($info[0] * $info[1] > 40_000_000) {
        throw new RuntimeException('أبعاد الصورة كبيرة جداً.');
    }
    $src = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
    if (!$src) {
        throw new RuntimeException('ملف الصورة تالف.');
    }
    $src = fix_orientation($src, $file['tmp_name'], $info[2]);
    $w = imagesx($src);
    $h = imagesy($src);
    $scale = min(1, $maxSide / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    $keepAlpha = in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true);
    if ($keepAlpha) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $dir = rtrim($dir, '/');
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('تعذّر إنشاء مجلد الصور، تحقق من صلاحيات المجلدات.');
    }
    $name = random_token(12) . ($keepAlpha ? '.png' : '.jpg');
    $ok = $keepAlpha ? imagepng($dst, "$dir/$name", 7) : imagejpeg($dst, "$dir/$name", 85);
    imagedestroy($src);
    imagedestroy($dst);
    if (!$ok) {
        throw new RuntimeException('تعذّر حفظ الصورة على الخادم، تحقق من صلاحيات المجلدات.');
    }
    return $name;
}

function fix_orientation($img, string $path, int $type)
{
    if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($path);
    $map = [3 => 180, 6 => -90, 8 => 90];
    $o = (int) ($exif['Orientation'] ?? 1);
    if (isset($map[$o]) && ($rotated = imagerotate($img, $map[$o], 0))) {
        imagedestroy($img);
        return $rotated;
    }
    return $img;
}

/** يحفظ صورة عامة في uploads/<folder>/<سنة>/<شهر> ويعيد المسار النسبي */
function store_public_image(array $file, string $folder, int $maxSide = 1800): string
{
    $sub = $folder . '/' . date('Y/m');
    $name = save_uploaded_image($file, UPLOADS . '/' . $sub, $maxSide);
    return $sub . '/' . $name;
}

function delete_public_file(?string $relative): void
{
    if (!$relative || str_contains($relative, '..')) {
        return;
    }
    $path = UPLOADS . '/' . ltrim($relative, '/');
    if (is_file($path)) {
        @unlink($path);
    }
}

/* ---------- الموقع ---------- */

function site_name(): string
{
    return (string) setting('site_name', 'مؤسسة الصحفيين والمثقفين الشباب في العراق');
}

function site_tagline(): string
{
    return (string) setting('site_tagline', 'المركز العام');
}

/** يسجّل عملية في سجل النشاط */
function log_activity(string $action, string $details = '', string $link = ''): void
{
    try {
        q('INSERT INTO activity (user_id, action, details, link) VALUES (?, ?, ?, ?)', [current_user()['id'] ?? null, $action, mb_substr($details, 0, 250), mb_substr($link, 0, 250)]);
    } catch (Throwable $e) {
        error_log('activity: ' . $e->getMessage());
    }
}
