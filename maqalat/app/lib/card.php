<?php
/**
 * توليد بطاقة العضوية كصورة PNG من قالب + بيانات العضو.
 * مواقع الحقول قابلة للتعديل بالسحب من لوحة التحكم ← قالب البطاقة.
 */
require_once __DIR__ . '/ArabicShaper.php';

const CARD_FONTS = [
    'medium'    => 'Cairo-Medium.ttf',
    'bold'      => 'Cairo-Bold.ttf',
    'extrabold' => 'Cairo-ExtraBold.ttf',
];

/** الحقول الإضافية (غير الموجودة في الاستمارة) التي يمكن وضعها على البطاقة */
function card_extra_keys(): array
{
    return [
        'site_name'     => 'اسم الموقع',
        'site_url'      => 'عنوان الموقع',
        'membership_no' => 'رقم العضوية',
        'verify_code'   => 'رمز التحقق',
        'issue_date'    => 'تاريخ الإصدار',
        'expiry_date'   => 'تاريخ الانتهاء',
    ];
}

/** كل المفاتيح المتاحة للبطاقة مع أسمائها */
function card_available_keys(): array
{
    $keys = card_extra_keys();
    foreach (membership_data_fields() as $f) {
        if (!in_array($f['type'], ['photo', 'agree'], true)) {
            $keys[$f['name']] = $f['label'];
        }
    }
    return $keys;
}

function card_default_config(): array
{
    $ink = '#1A1523';
    return [
        'template' => 'assets/card/default-template.png',
        'photo'    => ['enabled' => true, 'x' => 70, 'y' => 128, 'w' => 220, 'h' => 276, 'radius' => 22, 'border' => 6, 'border_color' => '#E9A23B'],
        'fields'   => [
            ['key' => 'site_name',       'x' => 1036, 'y' => 104, 'size' => 30, 'color' => '#4B2A6B', 'align' => 'right',  'font' => 'extrabold', 'max_width' => 560],
            ['key' => 'membership_no',   'x' => 180,  'y' => 506, 'size' => 26, 'color' => '#FFFFFF', 'align' => 'center', 'font' => 'extrabold', 'max_width' => 300],
            ['key' => 'verify_code',     'x' => 180,  'y' => 628, 'size' => 22, 'color' => '#FFFFFF', 'align' => 'center', 'font' => 'bold',      'max_width' => 300],
            ['key' => 'full_name',       'x' => 1140, 'y' => 290, 'size' => 36, 'color' => $ink, 'align' => 'right', 'font' => 'extrabold', 'max_width' => 720],
            ['key' => 'membership_type', 'x' => 1140, 'y' => 398, 'size' => 24, 'color' => $ink, 'align' => 'right', 'font' => 'bold', 'max_width' => 340],
            ['key' => 'specialization',  'x' => 760,  'y' => 398, 'size' => 24, 'color' => $ink, 'align' => 'right', 'font' => 'bold', 'max_width' => 340],
            ['key' => 'governorate',     'x' => 1140, 'y' => 500, 'size' => 24, 'color' => $ink, 'align' => 'right', 'font' => 'bold', 'max_width' => 340],
            ['key' => 'education',       'x' => 760,  'y' => 500, 'size' => 24, 'color' => $ink, 'align' => 'right', 'font' => 'bold', 'max_width' => 340],
            ['key' => 'issue_date',      'x' => 1140, 'y' => 602, 'size' => 23, 'color' => $ink, 'align' => 'right', 'font' => 'bold', 'max_width' => 340],
            ['key' => 'expiry_date',     'x' => 760,  'y' => 602, 'size' => 23, 'color' => $ink, 'align' => 'right', 'font' => 'bold', 'max_width' => 340],
            ['key' => 'site_url',        'x' => 400,  'y' => 716, 'size' => 17, 'color' => '#4B2A6B', 'align' => 'left', 'font' => 'bold', 'max_width' => 330],
        ],
    ];
}

function card_config(): array
{
    $saved = json_decode((string) setting('card_config', ''), true);
    if (!is_array($saved) || empty($saved['template'])) {
        return card_default_config();
    }
    return $saved;
}

/** القيم التي تُكتب على البطاقة */
function card_values(array $member): array
{
    $data = is_array($member['data'] ?? null) ? $member['data'] : (json_decode((string) ($member['data'] ?? '{}'), true) ?: []);
    $values = [];
    foreach ($data as $k => $v) {
        $values[$k] = field_display($v);
    }
    $issued = $member['issued_at'] ?? null ?: date('Y-m-d');
    $expires = $member['expires_at'] ?? null ?: date('Y-m-d', strtotime($issued . ' +' . membership_validity_months() . ' months'));
    $values['full_name'] = $member['full_name'] ?? ($values['full_name'] ?? '');
    $values['membership_no'] = $member['membership_no'] ?? '';
    $values['verify_code'] = member_verify_code($member);
    $values['site_name'] = site_name();
    $values['site_url'] = preg_replace('#^https?://(www\.)?#', '', base_url());
    $values['issue_date'] = date('Y/m/d', strtotime($issued));
    $values['expiry_date'] = date('Y/m/d', strtotime($expires));
    return $values;
}

function membership_validity_months(): int
{
    return max(1, (int) setting('membership_validity', '12'));
}

/** رمز قصير مطبوع على البطاقة يُستخدم في صفحة التحقق */
function member_verify_code(array $member): string
{
    return strtoupper(substr((string) ($member['token'] ?? ''), 0, 8));
}

function card_hex_color($img, string $hex): int
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $int = hexdec(substr(str_pad($hex, 6, '0'), 0, 6));
    return imagecolorallocate($img, ($int >> 16) & 255, ($int >> 8) & 255, $int & 255);
}

function card_font_path(string $font): string
{
    return APP_ROOT . '/assets/fonts/' . (CARD_FONTS[$font] ?? CARD_FONTS['bold']);
}

/** يكتب نصاً (عربي أو لاتيني) مع المحاذاة وتصغير الخط تلقائياً إذا تجاوز العرض */
function card_text($img, string $text, float $size, int $x, int $y, string $color, string $align = 'right', string $font = 'bold', int $maxWidth = 0): void
{
    $text = trim($text);
    if ($text === '') {
        return;
    }
    $fontFile = card_font_path($font);
    $visual = ArabicShaper::visual($text);
    $width = function (float $s) use ($fontFile, $visual) {
        $box = imagettfbbox($s, 0, $fontFile, $visual);
        return abs($box[2] - $box[0]);
    };
    $w = $width($size);
    while ($maxWidth > 0 && $w > $maxWidth && $size > 10) {
        $size -= 1;
        $w = $width($size);
    }
    $drawX = match ($align) {
        'center' => (int) round($x - $w / 2),
        'left'   => $x,
        default  => (int) round($x - $w),
    };
    imagettftext($img, $size, 0, $drawX, $y, card_hex_color($img, $color), $fontFile, $visual);
}

function card_load_image(string $path)
{
    if (!is_file($path)) {
        return null;
    }
    $img = @imagecreatefromstring((string) file_get_contents($path));
    return $img ?: null;
}

/** صورة شخصية مقصوصة لتملأ الإطار مع زوايا دائرية */
function card_photo($photoPath, int $w, int $h, int $radius)
{
    $src = card_load_image($photoPath);
    if (!$src) {
        return null;
    }
    $sw = imagesx($src);
    $sh = imagesy($src);
    $scale = max($w / $sw, $h / $sh);
    $cw = (int) round($w / $scale);
    $ch = (int) round($h / $scale);
    $cx = (int) round(($sw - $cw) / 2);
    $cy = (int) round(($sh - $ch) / 4); // نميل للأعلى قليلاً لإظهار الوجه
    $cy = max(0, min($cy, $sh - $ch));

    $dst = imagecreatetruecolor($w, $h);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, $cx, $cy, $w, $h, $cw, $ch);
    imagedestroy($src);

    if ($radius > 0) {
        $r = min($radius, (int) floor(min($w, $h) / 2));
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        // [بداية المربع x, بداية المربع y, مركز الدائرة x, مركز الدائرة y]
        $corners = [[0, 0, $r, $r], [$w - $r, 0, $w - $r, $r], [0, $h - $r, $r, $h - $r], [$w - $r, $h - $r, $w - $r, $h - $r]];
        foreach ($corners as [$x0, $y0, $ccx, $ccy]) {
            for ($x = $x0; $x < $x0 + $r; $x++) {
                for ($y = $y0; $y < $y0 + $r; $y++) {
                    $dx = $x + 0.5 - $ccx;
                    $dy = $y + 0.5 - $ccy;
                    $d = sqrt($dx * $dx + $dy * $dy);
                    if ($d > $r) {
                        imagesetpixel($dst, $x, $y, $transparent);
                    } elseif ($d > $r - 1) {
                        // حافة ناعمة
                        $rgb = imagecolorat($dst, $x, $y);
                        $alpha = (int) round(127 * ($d - ($r - 1)));
                        imagesetpixel($dst, $x, $y, imagecolorallocatealpha($dst, ($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255, $alpha));
                    }
                }
            }
        }
    }
    return $dst;
}

/**
 * يرسم البطاقة ويعيد صورة GD.
 * @param array       $values    القيم (من card_values)
 * @param string|null $photoPath المسار الكامل للصورة الشخصية
 */
function card_render(array $values, ?string $photoPath, ?array $cfg = null)
{
    $cfg = $cfg ?? card_config();
    $template = card_load_image(APP_ROOT . '/' . ltrim($cfg['template'], '/'))
        ?? card_load_image(APP_ROOT . '/assets/card/default-template.png');
    if (!$template) {
        throw new RuntimeException('قالب البطاقة غير موجود.');
    }
    $img = imagecreatetruecolor(imagesx($template), imagesy($template));
    imagealphablending($img, false);
    imagesavealpha($img, true);
    imagecopy($img, $template, 0, 0, 0, 0, imagesx($template), imagesy($template));
    imagedestroy($template);
    imagealphablending($img, true);

    $p = $cfg['photo'] ?? [];
    if (!empty($p['enabled']) && $photoPath) {
        $border = (int) ($p['border'] ?? 0);
        if ($border > 0) {
            $frame = card_photo_frame((int) $p['w'] + 2 * $border, (int) $p['h'] + 2 * $border, (int) $p['radius'] + $border, $p['border_color'] ?? '#E9A23B');
            imagecopy($img, $frame, (int) $p['x'] - $border, (int) $p['y'] - $border, 0, 0, imagesx($frame), imagesy($frame));
            imagedestroy($frame);
        }
        $photo = card_photo($photoPath, (int) $p['w'], (int) $p['h'], (int) ($p['radius'] ?? 0));
        if ($photo) {
            imagecopy($img, $photo, (int) $p['x'], (int) $p['y'], 0, 0, (int) $p['w'], (int) $p['h']);
            imagedestroy($photo);
        }
    }

    foreach ($cfg['fields'] ?? [] as $f) {
        $text = (string) ($values[$f['key']] ?? '');
        if (!empty($f['prefix'])) {
            $text = $f['prefix'] . ' ' . $text;
        }
        card_text($img, $text, (float) $f['size'], (int) $f['x'], (int) $f['y'], $f['color'] ?? '#000000', $f['align'] ?? 'right', $f['font'] ?? 'bold', (int) ($f['max_width'] ?? 0));
    }
    return $img;
}

function card_photo_frame(int $w, int $h, int $r, string $color)
{
    $im = imagecreatetruecolor($w, $h);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
    $col = card_hex_color($im, $color);
    $r = min($r, (int) floor(min($w, $h) / 2));
    imagefilledrectangle($im, $r, 0, $w - $r - 1, $h - 1, $col);
    imagefilledrectangle($im, 0, $r, $w - 1, $h - $r - 1, $col);
    foreach ([[$r, $r], [$w - $r - 1, $r], [$r, $h - $r - 1], [$w - $r - 1, $h - $r - 1]] as [$cx, $cy]) {
        imagefilledellipse($im, $cx, $cy, $r * 2, $r * 2, $col);
    }
    return $im;
}

/** يولّد بطاقة العضو ويحفظها ويعيد اسم الملف */
function generate_member_card(array $member): string
{
    $photo = !empty($member['photo']) ? STORAGE . '/photos/' . $member['photo'] : null;
    $img = card_render(card_values($member), $photo);
    $dir = STORAGE . '/cards';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = $member['token'] . '.png';
    imagepng($img, "$dir/$name", 6);
    imagedestroy($img);
    return $name;
}

/** ينظّف إعدادات البطاقة القادمة من المحرر قبل حفظها أو معاينتها */
function card_clean_config($json, string $template): ?array
{
    if (!is_array($json) || !isset($json['fields'], $json['photo']) || !is_array($json['fields'])) {
        return null;
    }
    $hex = fn($v, $d) => is_string($v) && preg_match('/^#[0-9a-f]{6}$/i', $v) ? strtoupper($v) : $d;
    $p = $json['photo'];
    $clean = ['template' => $template, 'photo' => [
        'enabled' => !empty($p['enabled']),
        'x' => (int) ($p['x'] ?? 0), 'y' => (int) ($p['y'] ?? 0),
        'w' => max(10, (int) ($p['w'] ?? 100)), 'h' => max(10, (int) ($p['h'] ?? 100)),
        'radius' => max(0, (int) ($p['radius'] ?? 0)),
        'border' => max(0, min(60, (int) ($p['border'] ?? 0))),
        'border_color' => $hex($p['border_color'] ?? '', '#E9A23B'),
    ], 'fields' => []];
    $keys = array_keys(card_available_keys());
    foreach (array_slice($json['fields'], 0, 40) as $fl) {
        if (!is_array($fl) || !in_array($fl['key'] ?? '', $keys, true)) {
            continue;
        }
        $clean['fields'][] = [
            'key' => $fl['key'],
            'x' => (int) ($fl['x'] ?? 0), 'y' => (int) ($fl['y'] ?? 0),
            'size' => max(6, min(200, (float) ($fl['size'] ?? 20))),
            'color' => $hex($fl['color'] ?? '', '#000000'),
            'align' => in_array($fl['align'] ?? '', ['right', 'center', 'left'], true) ? $fl['align'] : 'right',
            'font' => array_key_exists($fl['font'] ?? '', CARD_FONTS) ? $fl['font'] : 'bold',
            'max_width' => max(0, (int) ($fl['max_width'] ?? 0)),
            'prefix' => mb_substr(trim((string) ($fl['prefix'] ?? '')), 0, 40),
        ];
    }
    return $clean;
}
