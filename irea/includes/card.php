<?php
/**
 * توليد بطاقة العضوية كصورة PNG من قالب + بيانات العضو.
 * مواقع الحقول قابلة للتعديل من لوحة التحكم ← إعدادات البطاقة.
 */
require_once __DIR__ . '/arabic.php';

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
        'membership_no' => 'رقم العضوية',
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
    $label = '#8A8580';
    $value = '#1C1B1A';
    return [
        'template' => 'assets/card/default-template.png',
        'photo'    => ['enabled' => true, 'x' => 64, 'y' => 214, 'w' => 214, 'h' => 268, 'radius' => 18, 'border' => 0, 'border_color' => '#A4161A'],
        'fields'   => [
            ['key' => 'site_name',       'x' => 852, 'y' => 84,  'size' => 28, 'color' => '#FFFFFF', 'align' => 'right', 'font' => 'extrabold', 'max_width' => 540],
            ['key' => 'full_name',       'x' => 948, 'y' => 262, 'size' => 34, 'color' => $value, 'align' => 'right', 'font' => 'extrabold', 'max_width' => 600],
            ['key' => 'membership_no',   'x' => 948, 'y' => 366, 'size' => 24, 'color' => '#A4161A', 'align' => 'right', 'font' => 'bold', 'max_width' => 290],
            ['key' => 'membership_type', 'x' => 636, 'y' => 366, 'size' => 24, 'color' => $value, 'align' => 'right', 'font' => 'bold', 'max_width' => 290],
            ['key' => 'specialization',  'x' => 948, 'y' => 456, 'size' => 22, 'color' => $value, 'align' => 'right', 'font' => 'bold', 'max_width' => 290],
            ['key' => 'governorate',     'x' => 636, 'y' => 456, 'size' => 22, 'color' => $value, 'align' => 'right', 'font' => 'bold', 'max_width' => 290],
            ['key' => 'issue_date',      'x' => 948, 'y' => 546, 'size' => 21, 'color' => $value, 'align' => 'right', 'font' => 'bold', 'max_width' => 290],
            ['key' => 'expiry_date',     'x' => 636, 'y' => 546, 'size' => 21, 'color' => $value, 'align' => 'right', 'font' => 'bold', 'max_width' => 290],
        ],
        '_label_color' => $label,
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
    $created = $member['created_at'] ?? date('Y-m-d H:i:s');
    $months = (int) config('card_validity_months', 12);
    $values = [];
    foreach ($data as $k => $v) {
        $values[$k] = field_display($v);
    }
    $values['full_name'] = $member['full_name'] ?? ($values['full_name'] ?? '');
    $values['membership_no'] = $member['membership_no'] ?? '';
    $values['site_name'] = site_name();
    $values['issue_date'] = date('Y/m/d', strtotime($created));
    $values['expiry_date'] = date('Y/m/d', strtotime($created . " +{$months} months"));
    return $values;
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
    imagecopy($img, $template, 0, 0, 0, 0, imagesx($template), imagesy($template));
    imagedestroy($template);
    imagealphablending($img, true);

    $p = $cfg['photo'] ?? [];
    if (!empty($p['enabled']) && $photoPath) {
        $border = (int) ($p['border'] ?? 0);
        if ($border > 0) {
            $frame = card_photo_frame((int) $p['w'] + 2 * $border, (int) $p['h'] + 2 * $border, (int) $p['radius'] + $border, $p['border_color'] ?? '#F2A900');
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
