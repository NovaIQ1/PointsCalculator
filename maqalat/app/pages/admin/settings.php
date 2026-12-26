<?php
/** إعدادات الموقع */
require_once APP_ROOT . '/app/lib/mailer.php';

$groups = [
    'site' => ['الموقع', [
        'site_name'        => ['اسم الموقع', 'text', 'مِداد'],
        'site_tagline'     => ['الشعار (سطر قصير تحت الاسم)', 'text', 'منصة للمقالات والأفكار الجادّة'],
        'site_description' => ['وصف الموقع (يظهر في التذييل ولمحركات البحث)', 'textarea', ''],
    ]],
    'about' => ['صفحة «من نحن»', [
        'about_title'  => ['عنوان الصفحة', 'text', 'من نحن'],
        'about_text'   => ['النص (اترك سطراً فارغاً بين الفقرات)', 'textarea-lg', ''],
        'about_values' => ['ما نؤمن به (كل قيمة في سطر)', 'textarea', ''],
    ]],
    'membership' => ['العضوية والبطاقة', [
        'membership_open'     => ['استقبال طلبات العضوية', 'bool', '1'],
        'notify_email'        => ['البريد الذي تصله بطاقة كل عضو جديد', 'email', ''],
        'membership_prefix'   => ['بادئة رقم العضوية (أحرف إنجليزية)', 'text', 'MD'],
        'membership_validity' => ['مدة صلاحية البطاقة بالأشهر', 'number', '12'],
        'verify_enabled'      => ['تفعيل صفحة «التحقق من بطاقة» للعموم', 'bool', '1'],
    ]],
    'contact' => ['التواصل والشبكات', [
        'contact_email'    => ['بريد التواصل', 'email', ''],
        'contact_phone'    => ['رقم الهاتف', 'text', ''],
        'contact_address'  => ['العنوان', 'text', ''],
        'social_facebook'  => ['فيسبوك', 'url', ''],
        'social_instagram' => ['إنستغرام', 'url', ''],
        'social_x'         => ['X (تويتر)', 'url', ''],
        'social_telegram'  => ['تيليگرام', 'url', ''],
        'social_youtube'   => ['يوتيوب', 'url', ''],
    ]],
];
$tab = isset($groups[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'site';
$errors = [];

if (is_post()) {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'test_mail') {
        $to = (string) setting('notify_email');
        if (!$to) {
            flash('error', 'احفظ بريد الإشعارات أولاً.');
        } elseif (send_mail($to, 'رسالة تجريبية من ' . site_name(), '<div dir="rtl" style="font-family:Tahoma,sans-serif"><h2>البريد يعمل ✓</h2><p>ستصلك بطاقات الأعضاء الجدد على هذا العنوان.</p></div>')) {
            flash('success', 'أُرسلت رسالة تجريبية إلى ' . $to . '. تحقق من صندوق الوارد (والبريد المزعج).');
        } else {
            flash('error', 'فشل الإرسال. فعّل SMTP وأدخل بياناته في ملف config.php ثم جرّب مجدداً.');
        }
        redirect(admin_url('settings', ['tab' => 'membership']));
    }
    foreach ($groups[$tab][1] as $key => [$label, $type]) {
        $val = $type === 'bool' ? (!empty($_POST[$key]) ? '1' : '0') : trim((string) ($_POST[$key] ?? ''));
        if ($val !== '' && $type === 'email' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $errors[$key] = 'البريد غير صحيح.';
        } elseif ($val !== '' && $type === 'url' && !preg_match('#^https?://#i', $val)) {
            $errors[$key] = 'يجب أن يبدأ الرابط بـ https://';
        } elseif ($key === 'membership_prefix' && $val !== '' && !preg_match('/^[A-Za-z0-9]{1,8}$/', $val)) {
            $errors[$key] = 'حتى 8 أحرف إنجليزية أو أرقام.';
        } elseif ($type === 'number' && $val !== '' && ((int) $val < 1 || (int) $val > 120)) {
            $errors[$key] = 'أدخل رقماً بين 1 و120.';
        }
        $_POST[$key] = $val;
    }
    if (!$errors) {
        foreach ($groups[$tab][1] as $key => $def) {
            set_setting($key, $key === 'membership_prefix' ? strtoupper($_POST[$key]) : $_POST[$key]);
        }
        log_activity('عدّل الإعدادات', $groups[$tab][0]);
        flash('success', 'حُفظت الإعدادات.');
        redirect(admin_url('settings', ['tab' => $tab]));
    }
}

admin_header('الإعدادات', 'settings');
?>
<nav class="tabs" aria-label="أقسام الإعدادات">
  <?php foreach ($groups as $k => [$label]): ?><a href="<?= e(admin_url('settings', ['tab' => $k])) ?>" class="<?= $tab === $k ? 'is-active' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
</nav>
<form method="post" class="panel form-panel narrow">
  <?= csrf_field() ?>
  <div class="form-stack">
  <?php foreach ($groups[$tab][1] as $key => [$label, $type, $placeholder]):
      $val = is_post() ? (string) ($_POST[$key] ?? '') : (string) setting($key, $type === 'bool' || $type === 'number' || $key === 'membership_prefix' ? $placeholder : '');
      $er = $errors[$key] ?? null; ?>
    <?php if ($type === 'bool'): ?>
      <label class="check check-card"><input type="checkbox" name="<?= e($key) ?>" value="1" <?= $val === '1' ? 'checked' : '' ?>><span><b><?= e($label) ?></b></span></label>
    <?php else: ?>
      <div class="field<?= $er ? ' has-error' : '' ?>">
        <label for="s-<?= e($key) ?>"><?= e($label) ?></label>
        <?php if (str_starts_with($type, 'textarea')): ?>
          <textarea id="s-<?= e($key) ?>" name="<?= e($key) ?>" rows="<?= $type === 'textarea-lg' ? 10 : 4 ?>"><?= e($val) ?></textarea>
        <?php else: ?>
          <input id="s-<?= e($key) ?>" type="<?= $type === 'number' ? 'number' : ($type === 'email' ? 'email' : ($type === 'url' ? 'url' : 'text')) ?>" name="<?= e($key) ?>" value="<?= e($val) ?>" placeholder="<?= e($placeholder) ?>" <?= in_array($type, ['email', 'url'], true) || $key === 'membership_prefix' ? 'dir="ltr"' : '' ?>>
        <?php endif; ?>
        <?php if ($er): ?><p class="field-error"><?= e($er) ?></p><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
  </div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">حفظ الإعدادات</button></div>
</form>
<?php if ($tab === 'membership'): ?>
<section class="panel form-panel narrow">
  <h2 class="form-title">اختبار البريد</h2>
  <p class="muted">ترسل البطاقات عبر <?= config('smtp.enabled') ? 'SMTP (' . e(config('smtp.host')) . ')' : 'دالة mail() في الخادم — يُنصح بتفعيل SMTP في config.php' ?>.</p>
  <form method="post"><?= csrf_field() ?><button class="btn" name="action" value="test_mail"><?= icon('mail') ?> إرسال رسالة تجريبية</button></form>
</section>
<?php endif; ?>
<?php admin_footer();
