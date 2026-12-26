<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/_layout.php';
require_perm('admin');

$groups = [
    'عام' => [
        'site_name'          => ['اسم الموقع', 'text', 'منصة المقالات'],
        'tagline'            => ['الوصف المختصر (يظهر تحت الاسم)', 'text', 'مقالات وآراء ودراسات بأقلام نخبة من الكتّاب'],
        'article_categories' => ['أقسام المقالات (كل قسم في سطر) — تظهر في شريط القائمة', 'textarea', DEFAULT_CATEGORIES],
        'membership_open'    => ['استقبال طلبات العضوية', 'toggle', '1'],
        'notify_email'       => ['البريد الذي تصله بطاقات الأعضاء الجدد', 'email', ''],
    ],
    'صفحة «من نحن»' => [
        'about_title' => ['عنوان الصفحة', 'text', 'من نحن'],
        'about_text'  => ['النص (افصل الفقرات بسطر فارغ)', 'textarea', ''],
        'goals'       => ['رسالتنا (كل نقطة في سطر)', 'textarea', ''],
    ],
    'التواصل' => [
        'contact_address'  => ['العنوان', 'text', ''],
        'contact_phone'    => ['الهاتف', 'text', ''],
        'contact_email'    => ['البريد الإلكتروني', 'email', ''],
        'social_facebook'  => ['فيسبوك (رابط)', 'url', ''],
        'social_instagram' => ['إنستغرام (رابط)', 'url', ''],
        'social_telegram'  => ['تيليگرام (رابط)', 'url', ''],
        'social_x'         => ['X / تويتر (رابط)', 'url', ''],
        'social_youtube'   => ['يوتيوب (رابط)', 'url', ''],
    ],
];

if (is_post()) {
    csrf_check();
    $errors = [];
    foreach ($groups as $fields) {
        foreach ($fields as $key => [$label, $type]) {
            $val = $type === 'toggle' ? (empty($_POST[$key]) ? '0' : '1') : trim((string) ($_POST[$key] ?? ''));
            if ($val !== '' && $type === 'email' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "«{$label}» غير صحيح.";
                continue;
            }
            if ($val !== '' && $type === 'url' && !preg_match('#^https?://#i', $val)) {
                $errors[] = "«{$label}» يجب أن يبدأ بـ https://";
                continue;
            }
            set_setting($key, $val);
        }
    }
    foreach ($errors as $err) {
        flash('error', $err);
    }
    if (!$errors) {
        flash('success', 'تم حفظ الإعدادات.');
    }
    redirect('admin/settings.php');
}

admin_header('إعدادات الموقع', 'settings');
?>
<form method="post" class="settings-form">
  <?= csrf_field() ?>
  <?php foreach ($groups as $title => $fields): ?>
    <section class="panel pad">
      <h2><?= e($title) ?></h2>
      <div class="stack">
      <?php foreach ($fields as $key => [$label, $type, $default]): $val = setting($key, $default); ?>
        <?php if ($type === 'toggle'): ?>
          <label class="check"><input type="checkbox" name="<?= $key ?>" value="1"<?= $val === '1' ? ' checked' : '' ?>> <?= e($label) ?></label>
        <?php elseif ($type === 'textarea'): ?>
          <label><?= e($label) ?><textarea name="<?= $key ?>" rows="4"><?= e($val) ?></textarea></label>
        <?php else: ?>
          <label><?= e($label) ?><input type="<?= $type ?>" name="<?= $key ?>" value="<?= e($val) ?>"<?= in_array($type, ['email', 'url'], true) ? ' dir="ltr"' : '' ?>></label>
        <?php endif; ?>
      <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
  <div class="sticky-actions"><button class="btn btn-primary btn-lg">حفظ الإعدادات</button></div>
</form>
<?php admin_footer(); ?>
