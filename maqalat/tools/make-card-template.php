<?php
/**
 * يولّد قالب هوية العضوية الافتراضي assets/card/default-template.png بهوية المؤسسة (الشعار والألوان).
 * التشغيل: php tools/make-card-template.php
 * (البيانات المتغيرة — الاسم والصورة والرقم ورمز QR — تُكتب لاحقاً عند إصدار كل هوية)
 */
define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/app/lib/ArabicShaper.php';
const CARD_FONTS = ['medium' => 'Cairo-Medium.ttf', 'bold' => 'Cairo-Bold.ttf', 'extrabold' => 'Cairo-ExtraBold.ttf'];

function hexc($im, string $hex, int $a = 0): int
{
    return imagecolorallocatealpha($im, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)), $a);
}

function txt($im, string $text, float $size, int $x, int $y, string $color, string $align = 'right', string $font = 'bold'): void
{
    $file = APP_ROOT . '/assets/fonts/' . CARD_FONTS[$font];
    $visual = ArabicShaper::visual($text);
    $box = imagettfbbox($size, 0, $file, $visual);
    $w = abs($box[2] - $box[0]);
    $dx = match ($align) { 'center' => (int) round($x - $w / 2), 'left' => $x, default => (int) round($x - $w) };
    imagettftext($im, $size, 0, $dx, $y, hexc($im, $color), $file, $visual);
}

function lerp(array $a, array $b, float $t): array
{
    return [(int) round($a[0] + ($b[0] - $a[0]) * $t), (int) round($a[1] + ($b[1] - $a[1]) * $t), (int) round($a[2] + ($b[2] - $a[2]) * $t)];
}

$W = 1200;
$H = 760;
$S = 2; // نرسم الأشكال بحجم مضاعف ثم نصغّر لحواف ناعمة
$big = imagecreatetruecolor($W * $S, $H * $S);
imagealphablending($big, false);
imagesavealpha($big, true);
imagefill($big, 0, 0, imagecolorallocatealpha($big, 0, 0, 0, 127));
imagealphablending($big, true);

$roundRect = function ($im, $x1, $y1, $x2, $y2, $r, $col) {
    imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $col);
    imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $col);
    foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
        imagefilledellipse($im, $cx, $cy, $r * 2, $r * 2, $col);
    }
};
// جسم الهوية بزوايا دائرية
$roundRect($big, 0, 0, $W * $S - 1, $H * $S - 1, 36 * $S, hexc($big, '#FBFCF9'));

// قناع الزوايا: نرسم الرأس والتذييل ثم نقصّ ما خرج عن الحواف الدائرية
$deep = [0x0E, 0x3B, 0x22];
$green = [0x1F, 0x7A, 0x35];
$headH = 150 * $S;
for ($x = 0; $x < $W * $S; $x++) {
    $c = lerp($deep, $green, $x / ($W * $S));
    imageline($big, $x, 0, $x, $headH, imagecolorallocate($big, ...$c));
}
// خط متدرج (أخضر ← أحمر) مثل خريطة الشعار
$stops = [[0x4A, 0xB7, 0x4E], [0xA6, 0x92, 0x47], [0xD8, 0x64, 0x41], [0xEB, 0x41, 0x3D]];
for ($x = 0; $x < $W * $S; $x++) {
    $t = $x / ($W * $S) * 3;
    $i = min(2, (int) floor($t));
    imageline($big, $W * $S - 1 - $x, $headH, $W * $S - 1 - $x, $headH + 7 * $S, imagecolorallocate($big, ...lerp($stops[$i], $stops[$i + 1], $t - $i)));
}
// التذييل
imagefilledrectangle($big, 0, 712 * $S, $W * $S, $H * $S, imagecolorallocate($big, ...$deep));
// شارة «هوية عضوية»
$roundRect($big, 40 * $S, 46 * $S, 228 * $S, 102 * $S, 28 * $S, hexc($big, '#C8322E'));
// دائرة بيضاء خلف الشعار
imagefilledellipse($big, 1092 * $S, 75 * $S, 128 * $S, 128 * $S, hexc($big, '#FFFFFF'));
// إطار الصورة الخفيف وصندوقا الرقم والرمز
$roundRect($big, 52 * $S, 474 * $S, 298 * $S, 552 * $S, 14 * $S, hexc($big, '#EEF7EF'));
$roundRect($big, 52 * $S, 568 * $S, 298 * $S, 646 * $S, 14 * $S, hexc($big, '#EEF7EF'));
// قص الزوايا الخارجة
imagealphablending($big, false);
$clear = imagecolorallocatealpha($big, 0, 0, 0, 127);
$r = 36 * $S;
for ($x = 0; $x < $r; $x++) {
    for ($y = 0; $y < $r; $y++) {
        if (hypot($x - $r, $y - $r) > $r) {
            foreach ([[$x, $y], [$W * $S - 1 - $x, $y], [$x, $H * $S - 1 - $y], [$W * $S - 1 - $x, $H * $S - 1 - $y]] as [$px, $py]) {
                imagesetpixel($big, $px, $py, $clear);
            }
        }
    }
}

$im = imagecreatetruecolor($W, $H);
imagealphablending($im, false);
imagesavealpha($im, true);
imagecopyresampled($im, $big, 0, 0, 0, 0, $W, $H, $W * $S, $H * $S);
imagedestroy($big);
imagealphablending($im, true);

// علامة مائية: الشعار باهتاً في وسط البطاقة
$logo = imagecreatefrompng(APP_ROOT . '/assets/img/logo.png');
$wm = 420;
$wmImg = imagecreatetruecolor($wm, $wm);
imagealphablending($wmImg, false);
imagesavealpha($wmImg, true);
imagecopyresampled($wmImg, $logo, 0, 0, 0, 0, $wm, $wm, imagesx($logo), imagesy($logo));
for ($y = 0; $y < $wm; $y++) {
    for ($x = 0; $x < $wm; $x++) {
        $rgba = imagecolorat($wmImg, $x, $y);
        $a = ($rgba >> 24) & 0x7F;
        $alpha = 127 - (int) round((127 - $a) * 0.07);
        imagesetpixel($wmImg, $x, $y, imagecolorallocatealpha($wmImg, ($rgba >> 16) & 255, ($rgba >> 8) & 255, $rgba & 255, $alpha));
    }
}
imagecopy($im, $wmImg, 560, 205, 0, 0, $wm, $wm);
imagedestroy($wmImg);
// الشعار في الرأس
imagecopyresampled($im, $logo, 1034, 17, 0, 0, 116, 116, imagesx($logo), imagesy($logo));
imagedestroy($logo);

$muted = '#6B7A70';
// الرأس
txt($im, 'مؤسسة الصحفيين والمثقفين الشباب في العراق', 24, 1012, 68, '#FFFFFF', 'right', 'extrabold');
txt($im, 'المركز العام', 19, 1012, 108, '#CFE8C9', 'right', 'bold');
txt($im, 'YOUTH JOURNALISTS AND CULTURED OF IRAQ FOUNDATION — N.G.O', 11, 1012, 134, '#A9D3A6', 'right', 'bold');
txt($im, 'هوية عضوية', 21, 134, 84, '#FFFFFF', 'center', 'extrabold');
txt($im, 'MEMBERSHIP ID', 11, 134, 128, '#CFE8C9', 'center', 'bold');

// عناوين الحقول
foreach ([
    [1140, 198, 'الاسم'],
    [1140, 290, 'الصفة'], [760, 290, 'نوع العضوية'],
    [1140, 380, 'التحصيل الدراسي'], [760, 380, 'محل الولادة'],
    [1140, 470, 'تاريخ الإصدار'], [760, 470, 'تاريخ الانتهاء'],
] as [$x, $y, $t]) {
    txt($im, $t, 14, $x, $y, $muted, 'right', 'bold');
}
$sep = hexc($im, '#E3E9E2');
foreach ([262, 352, 442, 532] as $y) {
    imagefilledrectangle($im, 360, $y, 1140, $y, $sep);
}
imagefilledrectangle($im, 1092, 530, 1140, 534, hexc($im, '#1F7A35'));

// تحت الصورة
txt($im, 'رقم العضوية', 13, 175, 497, $muted, 'center', 'bold');
txt($im, 'رمز التحقق', 13, 175, 591, $muted, 'center', 'bold');

// بجانب رمز QR
txt($im, 'للتحقق من صحة الهوية امسح الرمز', 17, 958, 604, '#15201A', 'right', 'extrabold');
txt($im, 'أو أدخل رقم العضوية ورمز التحقق في صفحة التحقق على موقع المؤسسة', 13, 958, 640, $muted, 'right', 'medium');

// التذييل
txt($im, 'هذه الهوية شخصية ولا يجوز استخدامها من غير صاحبها، وتُعد باطلة بعد تاريخ انتهائها', 13, 1140, 744, '#DCEBDD', 'right', 'medium');

imagepng($im, APP_ROOT . '/assets/card/default-template.png', 7);
echo "ok\n";
