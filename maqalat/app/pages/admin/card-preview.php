<?php
/** صورة القالب، أو معاينة بطاقة ببيانات تجريبية */
require_once APP_ROOT . '/app/lib/card.php';

$cfg = card_config();
if (($_GET['mode'] ?? '') === 'template') {
    $path = APP_ROOT . '/' . ltrim($cfg['template'], '/');
    if (!is_file($path) || str_contains($cfg['template'], '..')) {
        $path = APP_ROOT . '/assets/card/default-template.png';
    }
    header('Content-Type: ' . (getimagesize($path)['mime'] ?? 'image/png'));
    header('Cache-Control: private, max-age=86400');
    readfile($path);
    exit;
}

// المعاينة تستخدم الإعدادات المرسلة (قبل الحفظ) إن وجدت
if (is_post()) {
    csrf_verify();
    $cfg = card_clean_config(json_decode((string) ($_POST['config'] ?? ''), true), $cfg['template']) ?? $cfg;
}

$sample = ['full_name' => 'زينب علي حسين الموسوي', 'education_level' => 'بكالوريوس', 'birth_place' => 'بغداد', 'membership_type' => 'انتماء أول مرة',
    'current_job' => 'صحفية', 'province' => 'بغداد', 'phone_number' => '07701234567', 'birth_date' => '1994-05-14'];
foreach (membership_value_fields() as $f) {
    $sample[$f['name']] ??= !empty($f['options']) ? $f['options'][0] : '';
}
$values = card_values(['full_name' => $sample['full_name'], 'role_title' => 'إعلامية', 'data' => json_encode($sample, JSON_UNESCAPED_UNICODE),
    'membership_no' => format_membership_no(next_member_seq()), 'token' => str_repeat('a1b2c3d4', 5),
    'issued_at' => date('Y-m-d'), 'expires_at' => date('Y-m-d', strtotime('+' . membership_validity_months() . ' months'))]);

// صورة شخصية تجريبية
$ph = imagecreatetruecolor(600, 760);
for ($y = 0; $y < 760; $y++) {
    imageline($ph, 0, $y, 600, $y, imagecolorallocate($ph, 222 - (int) ($y / 14), 214 - (int) ($y / 12), 232 - (int) ($y / 16)));
}
$skin = imagecolorallocate($ph, 150, 128, 160);
imagefilledellipse($ph, 300, 300, 250, 300, $skin);
imagefilledellipse($ph, 300, 780, 540, 440, $skin);
$tmp = tempnam(sys_get_temp_dir(), 'ph');
imagepng($ph, $tmp);
imagedestroy($ph);
try {
    $img = card_render($values, $tmp, $cfg);
} finally {
    @unlink($tmp);
}
header('Content-Type: image/png');
header('Cache-Control: no-store');
imagepng($img);
