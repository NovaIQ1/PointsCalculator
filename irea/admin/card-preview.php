<?php
/** صورة القالب أو معاينة بطاقة ببيانات تجريبية (للوحة التحكم فقط) */
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/card.php';
require_perm('admin');

$cfg = card_config();
$mode = $_GET['mode'] ?? 'sample';

if ($mode === 'template') {
    $path = APP_ROOT . '/' . ltrim($cfg['template'], '/');
    if (!is_file($path)) {
        $path = APP_ROOT . '/assets/card/default-template.png';
    }
    header('Content-Type: ' . ((new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'image/png'));
    header('Cache-Control: private, max-age=86400');
    readfile($path);
    exit;
}

// معاينة: نستخدم الإعدادات المرسلة (غير المحفوظة بعد) إن وجدت
if (is_post()) {
    csrf_check();
    $posted = json_decode((string) ($_POST['config'] ?? ''), true);
    if (is_array($posted) && isset($posted['fields'])) {
        $posted['template'] = $cfg['template'];
        $cfg = $posted;
    }
}

$sample = [
    'full_name' => 'محمد عبد الله حسن الساعدي',
    'site_name' => site_name(),
    'membership_no' => config('membership_prefix', 'MEM') . '-' . date('Y') . '-0042',
    'issue_date' => date('Y/m/d'),
    'expiry_date' => date('Y/m/d', strtotime('+' . (int) config('card_validity_months', 12) . ' months')),
];
foreach (membership_data_fields() as $f) {
    if (!isset($sample[$f['name']])) {
        $sample[$f['name']] = !empty($f['options']) ? $f['options'][0] : match ($f['type']) {
            'email' => 'name@example.com', 'tel' => '07701234567', 'date' => '1990-05-14', 'number' => '7',
            default => 'الأدب العربي',
        };
    }
}

// صورة شخصية تجريبية
$ph = imagecreatetruecolor(600, 760);
for ($y = 0; $y < 760; $y++) {
    imageline($ph, 0, $y, 600, $y, imagecolorallocate($ph, 200 - (int) ($y / 12), 214 - (int) ($y / 14), 220 - (int) ($y / 16)));
}
imagefilledellipse($ph, 300, 300, 250, 300, imagecolorallocate($ph, 120, 132, 140));
imagefilledellipse($ph, 300, 760, 520, 420, imagecolorallocate($ph, 120, 132, 140));
$tmp = tempnam(sys_get_temp_dir(), 'ph');
imagepng($ph, $tmp);
imagedestroy($ph);

try {
    $img = card_render($sample, $tmp, $cfg);
} finally {
    @unlink($tmp);
}
header('Content-Type: image/png');
header('Cache-Control: no-store');
imagepng($img);
