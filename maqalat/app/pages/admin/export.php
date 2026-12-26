<?php
/** تصدير الأعضاء إلى Excel */
require_once APP_ROOT . '/app/lib/members.php';
require_once APP_ROOT . '/app/lib/Xlsx.php';
require_once APP_ROOT . '/app/lib/card.php';

$formFields = array_values(array_filter(membership_data_fields(), fn($f) => !in_array($f['type'], ['photo', 'agree'], true)));
$columns = ['membership_no' => 'رقم العضوية', 'status' => 'الحالة'];
foreach ($formFields as $f) {
    $columns['f:' . $f['name']] = $f['label'];
}
$columns += ['created_at' => 'تاريخ الطلب', 'expires_at' => 'صالحة حتى', 'verify_code' => 'رمز التحقق', 'photo_url' => 'رابط الصورة', 'card_url' => 'رابط البطاقة', 'admin_note' => 'ملاحظة داخلية'];

if (!empty($_GET['download'])) {
    [$where, $args] = members_filter($_GET);
    $chosen = array_values(array_intersect(array_keys($columns), (array) ($_GET['cols'] ?? array_keys($columns))));
    if (!$chosen) {
        $chosen = array_keys($columns);
    }
    $xlsx = new SimpleXlsx(array_merge(['ت'], array_map(fn($k) => $columns[$k], $chosen)), 'الأعضاء');
    $st = q("SELECT * FROM members WHERE {$where} ORDER BY id ASC", $args);
    $i = 0;
    while ($m = $st->fetch()) {
        $d = json_decode($m['data'], true) ?: [];
        $row = [++$i];
        foreach ($chosen as $k) {
            $row[] = match (true) {
                str_starts_with($k, 'f:')  => field_display($d[substr($k, 2)] ?? ''),
                $k === 'status'            => member_status_label($m['status']),
                $k === 'created_at'        => date('Y-m-d H:i', strtotime($m['created_at'])),
                $k === 'expires_at'        => (string) $m['expires_at'],
                $k === 'verify_code'       => member_verify_code($m),
                $k === 'photo_url'         => $m['photo'] ? full_url(admin_url('member-file', ['id' => $m['id'], 'type' => 'photo'])) : '',
                $k === 'card_url'          => $m['card_file'] ? full_url(url('card/' . $m['token'])) : '',
                default                    => (string) ($m[$k] ?? ''),
            };
        }
        $xlsx->addRow($row);
    }
    log_activity('صدّر الأعضاء إلى Excel', $i . ' عضو');
    $xlsx->download('الأعضاء-' . date('Y-m-d') . '.xlsx');
}

[$where, $args, $f] = members_filter($_GET);
$count = (int) q_value("SELECT COUNT(*) FROM members WHERE {$where}", $args);
$typeField = membership_field('membership_type');
admin_header('تصدير Excel', 'export');
?>
<form method="get" action="<?= e(base_path() . '/admin/') ?>" class="panel form-panel narrow" data-export-form>
  <input type="hidden" name="p" value="export">
  <p class="lead">نزّل بيانات الأعضاء بملف Excel منسّق من اليمين لليسار، ويُفتح مباشرة في Excel وGoogle Sheets.</p>

  <h2 class="form-title">أي الأعضاء؟</h2>
  <div class="field-grid">
    <div class="field"><label for="e-status">الحالة</label>
      <select id="e-status" name="status"><option value="">الكل</option><?php foreach (['pending', 'approved', 'rejected'] as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= e(member_status_label($s)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="e-gov">المحافظة</label>
      <select id="e-gov" name="gov"><option value="">الكل</option><?php foreach (IRAQ_GOVERNORATES as $g): ?><option <?= $f['gov'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
    <?php if ($typeField): ?>
    <div class="field"><label for="e-type">نوع العضوية</label>
      <select id="e-type" name="type"><option value="">الكل</option><?php foreach ($typeField['options'] as $t): ?><option <?= $f['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="field"><label for="e-q">بحث</label><input id="e-q" name="q" value="<?= e($f['q']) ?>" placeholder="اسم أو هاتف"></div>
    <div class="field"><label for="e-from">من تاريخ</label><input id="e-from" type="date" name="from" value="<?= e($f['from']) ?>"></div>
    <div class="field"><label for="e-to">إلى تاريخ</label><input id="e-to" type="date" name="to" value="<?= e($f['to']) ?>"></div>
  </div>
  <p class="muted">المطابق للفلترة الحالية: <b><?= ar_num($count) ?></b> عضو <button class="btn btn-sm btn-ghost" type="submit">تحديث العدد</button></p>

  <h2 class="form-title">الأعمدة <button type="button" class="link-btn" data-toggle-all>تحديد/إلغاء الكل</button></h2>
  <div class="col-picks">
    <?php foreach ($columns as $k => $label): ?>
      <label class="check"><input type="checkbox" name="cols[]" value="<?= e($k) ?>" <?= $k === 'admin_note' ? '' : 'checked' ?>> <?= e($label) ?></label>
    <?php endforeach; ?>
  </div>

  <div class="form-actions">
    <button class="btn btn-primary btn-lg" type="submit" name="download" value="1"><?= icon('download') ?> تنزيل ملف Excel</button>
  </div>
</form>
<?php admin_footer();
