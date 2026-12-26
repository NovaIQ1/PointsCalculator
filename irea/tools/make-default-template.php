<?php
/**
 * يولّد قالب البطاقة الافتراضي assets/card/default-template.png
 * التشغيل:  php tools/make-default-template.php
 * (يُستخدم فقط إلى أن يُرفع قالب البطاقة الحقيقي من لوحة التحكم)
 */
define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/arabic.php';

const S = 2;           // نرسم بضعف الدقة ثم نصغّر لحواف ناعمة
const W = 1012;
const H = 638;

$fonts = [
    'medium'    => APP_ROOT . '/assets/fonts/Cairo-Medium.ttf',
    'bold'      => APP_ROOT . '/assets/fonts/Cairo-Bold.ttf',
    'extrabold' => APP_ROOT . '/assets/fonts/Cairo-ExtraBold.ttf',
];

$im = imagecreatetruecolor(W * S, H * S);
imagealphablending($im, true);
$c = fn($hex, $a = 0) => imagecolorallocatealpha($im, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)), $a);

function rrect($im, $x1, $y1, $x2, $y2, $r, $col): void
{
    imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $col);
    imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $col);
    foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
        imagefilledellipse($im, $cx, $cy, $r * 2, $r * 2, $col);
    }
}

function txt($im, $text, $size, $x, $y, $col, $font, $align = 'right'): void
{
    $v = ArabicShaper::visual($text);
    $box = imagettfbbox($size * S, 0, $font, $v);
    $w = abs($box[2] - $box[0]);
    $dx = match ($align) { 'center' => $x * S - $w / 2, 'left' => $x * S, default => $x * S - $w };
    imagettftext($im, $size * S, 0, (int) $dx, $y * S, $col, $font, $v);
}

// الخلفية
imagefilledrectangle($im, 0, 0, W * S, H * S, $c('#FBF9F3'));

// دوائر شمس باهتة في الأسفل
foreach ([520, 420, 320, 220] as $i => $r) {
    imagefilledellipse($im, 40 * S, 700 * S, $r * 2 * S, $r * 2 * S, $c('#F2A900', 118 - $i * 2));
}

// الشريط العلوي بتدرج
for ($x = 0; $x < W * S; $x++) {
    $t = $x / (W * S);
    $r = (int) (0x0B + (0x13 - 0x0B) * $t);
    $g = (int) (0x3A + (0x5E - 0x3A) * $t);
    $b = (int) (0x34 + (0x52 - 0x34) * $t);
    imageline($im, $x, 0, $x, 172 * S, imagecolorallocate($im, $r, $g, $b));
}
imagefilledrectangle($im, 0, 172 * S, W * S, 178 * S, $c('#F2A900'));

// شعار: شمس بأشعة
$cx = 930 * S; $cy = 86 * S;
for ($i = 0; $i < 12; $i++) {
    $a = deg2rad($i * 30);
    $a1 = $a - 0.12; $a2 = $a + 0.12;
    $r1 = 40 * S; $r2 = 60 * S;
    imagefilledpolygon($im, [
        (int) ($cx + cos($a1) * $r1), (int) ($cy + sin($a1) * $r1),
        (int) ($cx + cos($a) * $r2), (int) ($cy + sin($a) * $r2),
        (int) ($cx + cos($a2) * $r1), (int) ($cy + sin($a2) * $r1),
    ], $c('#F2A900'));
}
imagefilledellipse($im, $cx, $cy, 66 * S, 66 * S, $c('#F2A900'));
// ورقة خضراء داخل الشمس
imagefilledellipse($im, $cx, $cy, 44 * S, 44 * S, $c('#0E3B36'));
imagefilledpolygon($im, [$cx - 12 * S, $cy + 12 * S, $cx + 14 * S, $cy - 14 * S, $cx + 2 * S, $cy + 14 * S], $c('#7FD3A8'));
imagefilledpolygon($im, [$cx - 12 * S, $cy + 12 * S, $cx + 14 * S, $cy - 14 * S, $cx - 14 * S, $cy - 2 * S], $c('#A8E6C4'));

txt($im, 'الجمعية العراقية للطاقة المتجددة', 26, 852, 82, $c('#FFFFFF'), $fonts['extrabold']);
txt($im, 'IRAQI RENEWABLE ENERGY ASSOCIATION', 14, 852, 124, $c('#BFE0D6'), $fonts['bold']);

// شارة "بطاقة عضوية"
rrect($im, 52 * S, 60 * S, 252 * S, 112 * S, 26 * S, $c('#F2A900'));
txt($im, 'بطاقة عضوية', 22, 152, 96, $c('#0B3A34'), $fonts['extrabold'], 'center');

// إطار الصورة
rrect($im, 58 * S, 208 * S, 284 * S, 488 * S, 22 * S, $c('#F2A900'));
rrect($im, 64 * S, 214 * S, 278 * S, 482 * S, 18 * S, $c('#E8E4D8'));
// أيقونة شخص (مرسومة في صورة منفصلة حتى لا تخرج عن الإطار)
$box = imagecreatetruecolor(214 * S, 268 * S);
imagefilledrectangle($box, 0, 0, 214 * S, 268 * S, imagecolorallocate($box, 0xE8, 0xE4, 0xD8));
$sil = imagecolorallocate($box, 0xCF, 0xC9, 0xB8);
imagefilledellipse($box, 107 * S, 104 * S, 84 * S, 84 * S, $sil);
imagefilledellipse($box, 107 * S, 262 * S, 150 * S, 160 * S, $sil);
imagecopy($im, $box, 64 * S, 232 * S, 0, 18 * S, 214 * S, 232 * S);

// عناوين الحقول
$label = $c('#7A8B86');
txt($im, 'الاسم الكامل', 16, 948, 214, $label, $fonts['bold']);
txt($im, 'رقم العضوية', 16, 948, 324, $label, $fonts['bold']);
txt($im, 'نوع العضوية', 16, 636, 324, $label, $fonts['bold']);
txt($im, 'الاختصاص', 16, 948, 414, $label, $fonts['bold']);
txt($im, 'المحافظة', 16, 636, 414, $label, $fonts['bold']);
txt($im, 'تاريخ الإصدار', 16, 948, 504, $label, $fonts['bold']);
txt($im, 'صالحة لغاية', 16, 636, 504, $label, $fonts['bold']);

// خطوط فاصلة
$line = $c('#E6E0CF');
foreach ([288, 378, 468] as $y) {
    imagefilledrectangle($im, 330 * S, $y * S, 948 * S, $y * S + 2, $line);
}

// الشريط السفلي
imagefilledrectangle($im, 0, 596 * S, W * S, H * S, $c('#0E3B36'));
txt($im, 'هذه البطاقة شخصية ولا يجوز استخدامها من قِبل الغير', 13, W / 2, 624, $c('#BFE0D6'), $fonts['medium'], 'center');

// تصغير للحجم النهائي
$out = imagecreatetruecolor(W, H);
imagecopyresampled($out, $im, 0, 0, 0, 0, W, H, W * S, H * S);
@mkdir(APP_ROOT . '/assets/card', 0775, true);
imagepng($out, APP_ROOT . '/assets/card/default-template.png', 9);
echo "OK: assets/card/default-template.png\n";
