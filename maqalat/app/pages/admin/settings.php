<?php
/** إعدادات الموقع */
require_once APP_ROOT . '/app/lib/mailer.php';

$groups = [
    'site' => ['المؤسسة', [
        'site_name'        => ['اسم المؤسسة', 'text'],
        'site_tagline'     => ['السطر تحت الاسم', 'text'],
        'site_name_en'     => ['الاسم بالإنجليزية', 'text-ltr'],
        'site_description' => ['وصف مختصر (يظهر في التذييل ولمحركات البحث)', 'textarea'],
        'about_facts'      => ['معلومات سريعة بجانب صفحة «عن المؤسسة» (كل سطر: العنوان | القيمة)', 'textarea'],
        'footer_note'      => ['سطر التسجيل في أسفل الموقع', 'text'],
    ]],
    'home' => ['الرئيسية', [
        'home_invite'        => ['نص دعوة التسجيل أعلى الصفحة الرئيسية', 'textarea'],
        'home_invite_button' => ['نص زر الدعوة', 'text'],
    ]],
    'membership' => ['الانتماء والهوية', [
        'membership_open'        => ['استقبال طلبات الانتماء والتجديد من الاستمارة', 'bool'],
        'notify_email'           => ['البريد الذي تصله هوية وبيانات كل متقدم جديد', 'email'],
        'membership_prefix'      => ['بادئة رقم العضوية (اختياري، أحرف إنجليزية) — فارغ = أرقام فقط تكمل السجل القديم', 'text-ltr'],
        'membership_start'       => ['أقل رقم عضوية للطلبات الجديدة (يكمل الترقيم من بعده إذا كان أكبر من آخر رقم)', 'number'],
        'membership_validity'    => ['مدة صلاحية الهوية بالأشهر', 'number'],
        'show_card_to_applicant' => ['إظهار الهوية للمتقدم فور إرسال الطلب (بدون الخيار: تظهر له بعد قبول طلبه فقط)', 'bool'],
        'verify_enabled'         => ['تفعيل صفحة «التحقق من هوية» ورمز QR على الهوية', 'bool'],
    ]],
    'registry' => ['سجل الأعضاء', [
        'registry_enabled'  => ['تفعيل صفحة سجل الأعضاء (صفحة مخفية لا تظهر في القائمة)', 'bool'],
        'registry_slug'     => ['رابط الصفحة (أحرف إنجليزية صغيرة وأرقام)', 'text-ltr'],
        'registry_list_all' => ['عرض كل الأعضاء عند فتح الصفحة (بدون الخيار: تظهر النتائج بعد البحث فقط)', 'bool'],
        'registry_note'     => ['تنبيه يظهر أعلى صفحة السجل', 'textarea'],
    ]],
    'contact' => ['التواصل والشبكات', [
        'contact_address'  => ['العنوان', 'text'],
        'contact_phone'    => ['رقم الهاتف', 'text-ltr'],
        'contact_phone2'   => ['رقم هاتف ثانٍ', 'text-ltr'],
        'contact_whatsapp' => ['رقم واتساب', 'text-ltr'],
        'contact_email'    => ['البريد الإلكتروني', 'email'],
        'contact_hours'    => ['أوقات الدوام', 'text'],
        'contact_map'      => ['رابط الموقع على خرائط Google', 'url'],
        'social_facebook'  => ['فيسبوك', 'url'],
        'social_instagram' => ['إنستغرام', 'url'],
        'social_x'         => ['X (تويتر)', 'url'],
        'social_telegram'  => ['تيليگرام', 'url'],
        'social_youtube'   => ['يوتيوب', 'url'],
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
        } elseif (send_mail($to, 'رسالة تجريبية من ' . site_name(), '<div dir="rtl" style="font-family:Tahoma,sans-serif"><h2>البريد يعمل ✓</h2><p>ستصلك هويات وبيانات المتقدمين الجدد على هذا العنوان.</p></div>')) {
            flash('success', 'أُرسلت رسالة تجريبية إلى ' . $to . '. تحقق من صندوق الوارد (والبريد المزعج).');
        } else {
            flash('error', 'فشل الإرسال. فعّل SMTP وأدخل بياناته في ملف config.php ثم جرّب مجدداً.');
        }
        redirect(admin_url('settings', ['tab' => 'membership']));
    }
    foreach ($groups[$tab][1] as $key => [$label, $type]) {
        $_POST[$key] = latin_digits((string) ($_POST[$key] ?? ''));
        $val = $type === 'bool' ? (!empty($_POST[$key]) ? '1' : '0') : trim((string) ($_POST[$key] ?? ''));
        if ($val !== '' && $type === 'email' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $errors[$key] = 'البريد غير صحيح.';
        } elseif ($val !== '' && $type === 'url' && !preg_match('#^https?://#i', $val)) {
            $errors[$key] = 'يجب أن يبدأ الرابط بـ https://';
        } elseif ($key === 'membership_prefix' && $val !== '' && !preg_match('/^[A-Za-z0-9]{1,8}$/', $val)) {
            $errors[$key] = 'حتى 8 أحرف إنجليزية أو أرقام.';
        } elseif ($key === 'membership_validity' && ((int) $val < 1 || (int) $val > 120)) {
            $errors[$key] = 'أدخل رقماً بين 1 و120.';
        } elseif ($key === 'membership_start' && $val !== '' && ((int) $val < 1 || (int) $val > 9999999)) {
            $errors[$key] = 'رقم غير صالح.';
        } elseif ($key === 'registry_slug' && !preg_match('/^[a-z0-9][a-z0-9\-_]{1,39}$/', $val)) {
            $errors[$key] = 'أحرف إنجليزية صغيرة وأرقام وشرطة فقط (حرفان على الأقل).';
        } elseif ($key === 'registry_slug' && in_array($val, ['admin', 'assets', 'uploads', 'storage', 'app', 'join', 'verify', 'privileges', 'conditions', 'about', 'contact', 'articles', 'search', 'category', 'author', 'card', 'feed', 'sitemap', 'v'], true)) {
            $errors[$key] = 'هذا الرابط محجوز لصفحة أخرى.';
        } elseif ($key === 'site_name' && $val === '') {
            $errors[$key] = 'اسم المؤسسة مطلوب.';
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
  <?php foreach ($groups[$tab][1] as $key => [$label, $type]):
      $val = is_post() ? (string) ($_POST[$key] ?? '') : opt($key);
      $er = $errors[$key] ?? null; ?>
    <?php if ($type === 'bool'): ?>
      <label class="check check-card"><input type="checkbox" name="<?= e($key) ?>" value="1" <?= $val === '1' ? 'checked' : '' ?>><span><b><?= e($label) ?></b></span></label>
    <?php else: ?>
      <div class="field<?= $er ? ' has-error' : '' ?>">
        <label for="s-<?= e($key) ?>"><?= e($label) ?></label>
        <?php if (str_starts_with($type, 'textarea')): ?>
          <textarea id="s-<?= e($key) ?>" name="<?= e($key) ?>" rows="<?= $type === 'textarea-lg' ? 10 : 4 ?>"><?= e($val) ?></textarea>
        <?php else: ?>
          <input id="s-<?= e($key) ?>" type="<?= $type === 'number' ? 'number' : ($type === 'email' ? 'email' : ($type === 'url' ? 'url' : 'text')) ?>" name="<?= e($key) ?>" value="<?= e($val) ?>" <?= in_array($type, ['email', 'url', 'text-ltr', 'number'], true) ? 'dir="ltr"' : '' ?>>
        <?php endif; ?>
        <?php if ($er): ?><p class="field-error"><?= e($er) ?></p><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
  </div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">حفظ الإعدادات</button></div>
</form>
<?php if ($tab === 'registry'): ?>
<section class="panel form-panel narrow">
  <h2 class="form-title">رابط صفحة السجل الحالي</h2>
  <p><a href="<?= e(registry_url()) ?>" target="_blank" dir="ltr"><?= e(full_url(registry_url())) ?></a></p>
  <p class="muted small">الروابط القديمة (mb25 و mb4 و mb2026) تُحوَّل تلقائياً إلى هذه الصفحة. إدارة الأعضاء والاستيراد من صفحة <a href="<?= e(admin_url('registry')) ?>">سجل الأعضاء</a>.</p>
</section>
<?php endif; ?>
<?php if ($tab === 'membership'): ?>
<section class="panel form-panel narrow">
  <h2 class="form-title">اختبار البريد</h2>
  <p class="muted">ترسل الهويات عبر <?= config('smtp.enabled') ? 'SMTP (' . e(config('smtp.host')) . ')' : 'دالة mail() في الخادم — يُنصح بتفعيل SMTP في config.php' ?>.</p>
  <form method="post"><?= csrf_field() ?><button class="btn" name="action" value="test_mail"><?= icon('mail') ?> إرسال رسالة تجريبية</button></form>
</section>
<?php endif; ?>
<?php admin_footer();
