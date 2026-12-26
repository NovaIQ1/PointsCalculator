<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/_layout.php';
require_perm('admin');

$groups = [
    'عام' => [
        'site_name'          => ['اسم الجمعية', 'text', 'الجمعية العراقية للطاقة المتجددة'],
        'tagline'            => ['الشعار المختصر', 'text', 'نحو مستقبل طاقة نظيفة ومستدامة في العراق'],
        'membership_open'    => ['استقبال طلبات العضوية', 'toggle', '1'],
        'show_stats'         => ['إظهار عدد الأعضاء والمقالات في الواجهة الرئيسية', 'toggle', '1'],
        'notify_email'       => ['البريد الذي تصله بطاقات الأعضاء الجدد', 'email', ''],
        'article_categories' => ['تصنيفات المقالات (كل تصنيف في سطر)', 'textarea', "أخبار\nمقالات\nفعاليات\nدراسات وتقارير"],
    ],
    'الواجهة الرئيسية' => [
        'hero_eyebrow' => ['النص الصغير أعلى العنوان', 'text', 'منظمة علمية مهنية غير ربحية'],
        'hero_title'   => ['العنوان الرئيسي', 'text', 'طاقة نظيفة لعراقٍ أكثر إشراقاً'],
        'hero_text'    => ['النص التعريفي', 'textarea', 'نجمع المهندسين والباحثين والمهتمين بالطاقة المتجددة في العراق لنشر المعرفة، ودعم المشاريع، والمساهمة في بناء مستقبل طاقة مستدام.'],
        'about_title'  => ['عنوان قسم «من نحن»', 'text', 'عن الجمعية'],
        'about_text'   => ['نص «من نحن» (افصل الفقرات بسطر فارغ)', 'textarea', ''],
        'goals'        => ['الأهداف (كل هدف في سطر)', 'textarea', ''],
    ],
    'التواصل' => [
        'contact_address'  => ['العنوان', 'text', ''],
        'contact_phone'    => ['الهاتف', 'text', ''],
        'contact_email'    => ['البريد الإلكتروني', 'email', ''],
        'social_facebook'  => ['فيسبوك (رابط)', 'url', ''],
        'social_instagram' => ['إنستغرام (رابط)', 'url', ''],
        'social_telegram'  => ['تيليگرام (رابط)', 'url', ''],
        'social_youtube'   => ['يوتيوب (رابط)', 'url', ''],
        'social_linkedin'  => ['لينكدإن (رابط)', 'url', ''],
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
