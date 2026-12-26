<?php
/**
 * يولّد قالب البطاقة الافتراضي assets/card/default-template.png
 * التشغيل: php tools/make-card-template.php
 * (البيانات المتغيرة مثل الاسم واسم الموقع تُكتب لاحقاً عند إصدار كل بطاقة)
 */
define('APP_ROOT', dirname(__DIR__));
function setting($k, $d = '') { return $d; }
function site_name() { return ''; }
function base_url() { return ''; }
function membership_data_fields() { return []; }
require APP_ROOT . '/app/lib/card.php';

$W = 1200;
$H = 760;
$S = 2; // نرسم بحجم مضاعف ثم نصغّر لحواف ناعمة
$im = imagecreatetruecolor($W * $S, $H * $S);
imagealphablending($im, false);
imagesavealpha($im, true);
imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
imagealphablending($im, true);

$c = fn($hex, $a = 0) => imagecolorallocatealpha($im, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)), $a);
$paper = $c('#FBF8F4');
$plum = $c('#4B2A6B');
$saffron = $c('#E9A23B');
$line = $c('#E7DFEE');

// خلفية البطاقة بزوايا دائرية
$r = 40 * $S;
$roundRect = function ($x1, $y1, $x2, $y2, $r, $col) use ($im) {
    imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $col);
    imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $col);
    foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
        imagefilledellipse($im, $cx, $cy, $r * 2, $r * 2, $col);
    }
};
$roundRect(0, 0, $W * $S - 1, $H * $S - 1, $r, $paper);

// الشريط الجانبي البنفسجي (يسار)
$band = 360 * $S;
$roundRect(0, 0, $band + $r, $H * $S - 1, $r, $plum);
imagefilledrectangle($im, $band, 0, $band + $r + 2, $H * $S - 1, $paper);
imagefilledrectangle($im, $band - 2, 0, $band, $H * $S - 1, $plum);
// خطوط مائلة خفيفة للزخرفة
imagesetthickness($im, 2 * $S);
for ($i = -$H * $S; $i < $band; $i += 34 * $S) {
    imageline($im, $i, $H * $S, $i + $H * $S, 0, $c('#FFFFFF', 122));
}
// قصّ الزخرفة خارج الشريط
imagealphablending($im, false);
imagefilledrectangle($im, $band, 0, $band + 6 * $S, $H * $S - 1, $paper);
imagealphablending($im, true);
// إعادة الزوايا الشفافة التي قد تكون الزخرفة غطّتها
imagealphablending($im, false);
$clear = imagecolorallocatealpha($im, 0, 0, 0, 127);
for ($x = 0; $x < $r; $x++) {
    for ($y = 0; $y < $r; $y++) {
        foreach ([[$x, $y, $r, $r], [$x, $H * $S - 1 - $y, $r, $H * $S - 1 - $r]] as [$px, $py, $cx, $cy]) {
            if (hypot($px - $cx, $py - $cy) > $r) {
                imagesetpixel($im, $px, $py, $clear);
            }
        }
    }
}
imagealphablending($im, true);
imagesetthickness($im, 1);

// شعار (قطرة حبر) أعلى اليمين
$lx = 1072 * $S;
$ly = 52 * $S;
$roundRect($lx, $ly, $lx + 68 * $S, $ly + 68 * $S, 16 * $S, $plum);
$drop = [];
for ($t = 0; $t <= 100; $t++) {
    $a = M_PI * 2 * $t / 100;
    $drop[] = $lx + 34 * $S + sin($a) * 15 * $S;
    $drop[] = $ly + 42 * $S + (cos($a) * 15 * $S);
}
imagefilledpolygon($im, $drop, $saffron);
imagefilledpolygon($im, [$lx + 34 * $S, $ly + 12 * $S, $lx + 20 * $S, $ly + 38 * $S, $lx + 48 * $S, $ly + 38 * $S], $saffron);

$scaled = imagecreatetruecolor($W, $H);
imagealphablending($scaled, false);
imagesavealpha($scaled, true);
imagecopyresampled($scaled, $im, 0, 0, 0, 0, $W, $H, $W * $S, $H * $S);
imagedestroy($im);
$im = $scaled;
imagealphablending($im, true);

$muted = '#8A7F95';
// عنوان البطاقة
card_text($im, 'بطاقة عضوية  ·  MEMBERSHIP CARD', 15, 1036, 142, $muted, 'right', 'bold');
imagefilledrectangle($im, 400, 182, 1140, 183, imagecolorallocate($im, 0xE7, 0xDF, 0xEE));
imagefilledrectangle($im, 1060, 180, 1140, 185, imagecolorallocate($im, 0xE9, 0xA2, 0x3B));

// عناوين الحقول
$labels = [
    [1140, 238, 'الاسم'],
    [1140, 352, 'نوع العضوية'], [760, 352, 'الاختصاص'],
    [1140, 454, 'المحافظة'], [760, 454, 'التحصيل الدراسي'],
    [1140, 556, 'تاريخ الإصدار'], [760, 556, 'تاريخ الانتهاء'],
];
foreach ($labels as [$x, $y, $t]) {
    card_text($im, $t, 15, $x, $y, $muted, 'right', 'bold');
}
// فواصل خفيفة بين الصفوف
foreach ([316, 418, 520, 622] as $y) {
    imagefilledrectangle($im, 400, $y, 1140, $y, imagecolorallocate($im, 0xEF, 0xE9, 0xF3));
}

// نصوص الشريط الجانبي
card_text($im, 'رقم العضوية', 15, 180, 466, '#E9A23B', 'center', 'bold');
card_text($im, 'رمز التحقق', 14, 180, 588, '#E9A23B', 'center', 'bold');
imagefilledrectangle($im, 120, 540, 240, 541, imagecolorallocatealpha($im, 255, 255, 255, 90));

// التذييل
imagefilledrectangle($im, 400, 668, 1140, 668, imagecolorallocate($im, 0xE7, 0xDF, 0xEE));
card_text($im, 'هذه البطاقة شخصية ولا يجوز استخدامها من غير صاحبها', 14, 1140, 716, $muted, 'right', 'medium');

imagepng($im, APP_ROOT . '/assets/card/default-template.png', 7);
echo "ok\n";
