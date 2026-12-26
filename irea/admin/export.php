<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/xlsx.php';
require __DIR__ . '/_layout.php';
require __DIR__ . '/_members_query.php';
require_perm('export');

$statusLabels = ['pending' => 'جديد', 'approved' => 'مقبول', 'rejected' => 'مرفوض'];

if (!empty($_GET['download'])) {
    [$w, $params] = members_filter($_GET);
    $fields = array_values(array_filter(membership_data_fields(), fn($f) => !in_array($f['type'], ['photo', 'agree'], true)));

    $headers = array_merge(['ت', 'رقم العضوية'], array_map(fn($f) => $f['label'], $fields), ['الحالة', 'تاريخ الطلب', 'رابط الصورة', 'رابط البطاقة']);
    $xlsx = new SimpleXlsx($headers, 'الأعضاء');
    $i = 0;
    $stmt = q("SELECT * FROM members WHERE $w ORDER BY id ASC", $params);
    while ($m = $stmt->fetch()) {
        $d = json_decode($m['data'], true) ?: [];
        $row = [++$i, (string) $m['membership_no']];
        foreach ($fields as $f) {
            $row[] = field_display($d[$f['name']] ?? '');
        }
        $row[] = $statusLabels[$m['status']] ?? $m['status'];
        $row[] = date('Y-m-d H:i', strtotime($m['created_at']));
        $row[] = $m['photo'] ? full_url('media.php?type=photo&id=' . $m['id']) : '';
        $row[] = $m['card_file'] ? full_url('membership-done.php?t=' . $m['token']) : '';
        $xlsx->addRow($row);
    }
    try {
        $xlsx->download('أعضاء-الجمعية-' . date('Y-m-d') . '.xlsx');
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
        redirect('admin/export.php');
    }
}

$total = (int) q('SELECT COUNT(*) FROM members')->fetchColumn();
admin_header('تصدير الأعضاء إلى Excel', 'export');
?>
<section class="panel pad narrow-panel">
  <p>يتم تصدير بيانات الأعضاء مع كل حقول الاستمارة إلى ملف Excel (‎.xlsx‎) يدعم العربية ومنسّق من اليمين لليسار.</p>
  <p class="muted">إجمالي الطلبات المسجلة: <strong><?= number_format($total) ?></strong></p>
  <form method="get" class="stack">
    <input type="hidden" name="download" value="1">
    <label>الحالة
      <select name="status">
        <option value="">الكل</option>
        <?php foreach ($statusLabels as $k => $label): ?><option value="<?= $k ?>"><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <div class="row-2">
      <label>من تاريخ<input type="date" name="from"></label>
      <label>إلى تاريخ<input type="date" name="to"></label>
    </div>
    <button class="btn btn-sun btn-lg">⇩ تحميل ملف Excel</button>
  </form>
</section>
<?php admin_footer(); ?>
