<?php
/** استيراد سجل الأعضاء من Excel أو CSV */
require_once APP_ROOT . '/app/lib/members.php';

$result = null;
if (is_post()) {
    csrf_verify();
    $up = $_FILES['file'] ?? null;
    $ext = strtolower(pathinfo((string) ($up['name'] ?? ''), PATHINFO_EXTENSION));
    if (!$up || ($up['error'] ?? 1) !== UPLOAD_ERR_OK) {
        flash('error', 'اختر ملف Excel (xlsx) أو CSV.');
    } elseif (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
        flash('error', 'الصيغة غير مدعومة. احفظ الملف بصيغة xlsx أو csv.');
    } elseif ($up['size'] > 8_000_000) {
        flash('error', 'الملف كبير جداً.');
    } else {
        try {
            $rows = read_table_file($up['tmp_name'], (string) $up['name']);
            $result = import_members($rows, !empty($_POST['update']));
            log_activity('استورد سجل الأعضاء', "أضيف {$result['added']} · حُدّث {$result['updated']} · تُخطي {$result['skipped']}", admin_url('registry'));
        } catch (Throwable $e) {
            flash('error', 'تعذّرت قراءة الملف: ' . $e->getMessage());
        }
    }
}

admin_header('استيراد سجل الأعضاء', 'registry', '<a class="btn btn-ghost" href="' . e(admin_url('registry')) . '">← سجل الأعضاء</a>');
?>
<?php if ($result): ?>
<section class="panel import-result">
  <h2>نتيجة الاستيراد</h2>
  <div class="stat-row">
    <div><b><?= $result['added'] ?></b><span>عضو جديد</span></div>
    <div><b><?= $result['updated'] ?></b><span>تحديث</span></div>
    <div><b><?= $result['skipped'] ?></b><span>تخطٍّ</span></div>
    <?php if ($result['empty']): ?><div><b><?= $result['empty'] ?></b><span>رقم شاغر بلا اسم</span></div><?php endif; ?>
  </div>
  <?php if ($result['errors']): ?><ul class="import-errors"><?php foreach (array_slice($result['errors'], 0, 30) as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
  <a class="btn btn-primary" href="<?= e(admin_url('registry')) ?>">عرض السجل</a>
</section>
<?php endif; ?>

<div class="settings-layout">
<section class="panel">
  <header class="panel-head"><h2>رفع الملف</h2></header>
  <form method="post" enctype="multipart/form-data" class="stack">
    <?= csrf_field() ?>
    <?= file_pick('file', '.xlsx,.csv', 'imp-file', true) ?>
    <label class="check"><input type="checkbox" name="update" value="1"> إذا كان رقم العضوية موجوداً: حدّث الاسم والصفة (بدون هذا الخيار يُتخطى)</label>
    <div><button class="btn btn-primary" type="submit"><?= icon('upload') ?> استيراد</button></div>
  </form>
</section>
<section class="panel">
  <header class="panel-head"><h2>شكل الملف</h2></header>
  <p>الصف الأول عناوين الأعمدة. الأعمدة المعروفة:</p>
  <ul class="plain-list">
    <li><b>رقم العضوية</b> (أو: الرقم، ت) — <span class="muted">مطلوب</span></li>
    <li><b>الاسم</b> (أو: الاسم الرباعي) — <span class="muted">مطلوب</span></li>
    <li><b>الصفة</b> — اختياري (عضو، إعلامي، الأمين العام…)</li>
    <li><b>الهاتف</b> و<b>تاريخ الانتهاء</b> — اختياريان</li>
  </ul>
  <p class="muted small">إذا لم يكن في الملف صف عناوين تُقرأ الأعمدة بالترتيب: رقم العضوية، الاسم، الصفة.
  الأعضاء المستوردون يظهرون في سجل الأعضاء بحالة «منتهية — بحاجة لتجديد» ما لم يُذكر تاريخ انتهاء، والترقيم الجديد للاستمارة يكمل بعد أكبر رقم مستورد.</p>
  <table class="table table-sm">
    <thead><tr><th>رقم العضوية</th><th>الاسم</th><th>الصفة</th></tr></thead>
    <tbody><tr><td>1</td><td>الاسم الرباعي واللقب</td><td>الأمين العام</td></tr><tr><td>2</td><td>…</td><td>عضو</td></tr></tbody>
  </table>
</section>
</div>
<?php admin_footer();
