<?php
/**
 * يولّد قالب البطاقة الافتراضي assets/card/default-template.png
 * التشغيل:  php tools/make-default-template.php
 * (يُستخدم فقط إلى أن يُرفع قالب البطاقة الحقيقي من لوحة التحكم)
 * اسم الموقع لا يُرسم هنا — يُكتب على البطاقة من الإعدادات وقت التوليد.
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

/** سنّ قلم (الشعار) بمركز وحجم */
function nib($im, $cx, $cy, $size, $fill, $cut): void
{
    $k = $size / 64;
    $p = fn($x, $y) => [(int) ($cx + ($x - 32) * $k * S), (int) ($cy + ($y - 32) * $k * S)];
    $pts = [];
    foreach ([[32, 10], [46, 30], [44, 35], [36, 52], [28, 52], [20, 35], [18, 30]] as [$x, $y]) {
        array_push($pts, ...$p($x, $y));
    }
    imagefilledpolygon($im, $pts, $fill);
    [$x1, $y1] = $p(30.8, 26);
    [$x2, $y2] = $p(33.2, 45);
    imagefilledrectangle($im, $x1, $y1, $x2, $y2, $cut);
    [$hx, $hy] = $p(32, 26);
    imagefilledellipse($im, $hx, $hy, (int) (7.2 * $k * S), (int) (7.2 * $k * S), $cut);
    [$bx1, $by1] = $p(26, 53.5);
    [$bx2, $by2] = $p(38, 57);
    imagefilledrectangle($im, $bx1, $by1, $bx2, $by2, $fill);
}

$ink = '#1C1B1A';
$red = '#A4161A';

// الخلفية: ورق دافئ
imagefilledrectangle($im, 0, 0, W * S, H * S, $c('#FAF7F1'));

// الشريط العلوي
for ($x = 0; $x < W * S; $x++) {
    $t = $x / (W * S);
    $v = (int) (0x18 + (0x2A - 0x18) * $t);
    imageline($im, $x, 0, $x, 172 * S, imagecolorallocate($im, $v, $v - 1, $v - 2 < 0 ? 0 : $v - 2));
}
imagefilledrectangle($im, 0, 172 * S, W * S, 178 * S, $c($red));

// الشعار
rrect($im, 884 * S, 44 * S, 968 * S, 128 * S, 18 * S, $c($red));
nib($im, 926 * S, 86 * S, 66, $c('#FFFFFF'), $c($red));

// مكان اسم الموقع يُكتب ديناميكياً عند (852, 84)
txt($im, 'MEMBERSHIP CARD', 13, 852, 124, $c('#B5AFA8'), $fonts['bold']);

// شارة "بطاقة عضوية"
rrect($im, 52 * S, 60 * S, 252 * S, 112 * S, 26 * S, $c($red));
txt($im, 'بطاقة عضوية', 22, 152, 96, $c('#FFFFFF'), $fonts['extrabold'], 'center');

// إطار الصورة
rrect($im, 58 * S, 208 * S, 284 * S, 488 * S, 22 * S, $c($ink));
rrect($im, 64 * S, 214 * S, 278 * S, 482 * S, 18 * S, $c('#ECE7DE'));
$box = imagecreatetruecolor(214 * S, 268 * S);
imagefilledrectangle($box, 0, 0, 214 * S, 268 * S, imagecolorallocate($box, 0xEC, 0xE7, 0xDE));
$sil = imagecolorallocate($box, 0xD2, 0xCB, 0xBF);
imagefilledellipse($box, 107 * S, 104 * S, 84 * S, 84 * S, $sil);
imagefilledellipse($box, 107 * S, 262 * S, 150 * S, 160 * S, $sil);
imagecopy($im, $box, 64 * S, 232 * S, 0, 18 * S, 214 * S, 232 * S);

// عناوين الحقول
$label = $c('#8A8580');
txt($im, 'الاسم الكامل', 16, 948, 214, $label, $fonts['bold']);
txt($im, 'رقم العضوية', 16, 948, 324, $label, $fonts['bold']);
txt($im, 'نوع العضوية', 16, 636, 324, $label, $fonts['bold']);
txt($im, 'الاختصاص', 16, 948, 414, $label, $fonts['bold']);
txt($im, 'المحافظة', 16, 636, 414, $label, $fonts['bold']);
txt($im, 'تاريخ الإصدار', 16, 948, 504, $label, $fonts['bold']);
txt($im, 'صالحة لغاية', 16, 636, 504, $label, $fonts['bold']);

// خطوط فاصلة
$line = $c('#E4DED2');
foreach ([288, 378, 468] as $y) {
    imagefilledrectangle($im, 330 * S, $y * S, 948 * S, $y * S + 2, $line);
}

// الشريط السفلي
imagefilledrectangle($im, 0, 596 * S, W * S, H * S, $c($ink));
imagefilledrectangle($im, 0, 596 * S, W * S, 598 * S, $c($red));
txt($im, 'هذه البطاقة شخصية ولا يجوز استخدامها من قِبل الغير', 13, W / 2, 624, $c('#B5AFA8'), $fonts['medium'], 'center');

$out = imagecreatetruecolor(W, H);
imagecopyresampled($out, $im, 0, 0, 0, 0, W, H, W * S, H * S);
@mkdir(APP_ROOT . '/assets/card', 0775, true);
imagepng($out, APP_ROOT . '/assets/card/default-template.png', 9);
echo "OK: assets/card/default-template.png\n";
