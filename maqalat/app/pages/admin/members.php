<?php
/** طلبات الانتماء والتجديد الواردة من الاستمارة */
require_once APP_ROOT . '/app/lib/members.php';

$_GET['source'] = 'form';
[$where, $args, $f] = members_filter($_GET);
unset($f['source']);
$total = (int) q_value("SELECT COUNT(*) FROM members WHERE {$where}", $args);
$pg = paginate($total, 25);
$members = q_all("SELECT * FROM members WHERE {$where} ORDER BY id DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}", $args);
$counts = ['' => (int) q_value("SELECT COUNT(*) FROM members WHERE source = 'form'")];
foreach (q_all("SELECT status, COUNT(*) n FROM members WHERE source = 'form' GROUP BY status") as $r) {
    $counts[$r['status']] = (int) $r['n'];
}
$filtersNoStatus = array_diff_key(array_filter($f), ['status' => 1]);
$hasFilters = (bool) $filtersNoStatus;

$actions = '<a class="btn btn-ghost" href="' . e(url('join')) . '" target="_blank">' . admin_icon('external') . ' الاستمارة</a>';
if (can('members.export')) {
    $actions .= '<a class="btn btn-primary" href="' . e(admin_url('export', array_filter($f) + ['source' => 'form'])) . '">' . icon('download') . ' تصدير Excel</a>';
}
admin_header('طلبات الانتماء والتجديد', 'members', $actions);
?>
<nav class="tabs" aria-label="حالة الطلب">
  <?php foreach (['' => 'الكل', 'pending' => 'قيد المراجعة', 'approved' => 'مقبول', 'rejected' => 'مرفوض'] as $k => $label): ?>
    <a href="<?= e(admin_url('members', ['status' => $k] + $filtersNoStatus)) ?>" class="<?= $f['status'] === $k ? 'is-active' : '' ?>"><?= e($label) ?> <em><?= $counts[$k] ?? 0 ?></em></a>
  <?php endforeach; ?>
</nav>

<form class="filter-bar" method="get" action="<?= e(base_path() . '/admin/') ?>">
  <input type="hidden" name="p" value="members">
  <?php if ($f['status']): ?><input type="hidden" name="status" value="<?= e($f['status']) ?>"><?php endif; ?>
  <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="الاسم أو الهاتف أو رقم العضوية…" aria-label="بحث">
  <select name="gov" aria-label="المحافظة"><option value="">كل المحافظات</option><?php foreach (IRAQ_GOVERNORATES as $g): ?><option <?= $f['gov'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select>
  <select name="type" aria-label="نوع الطلب"><option value="">انتماء وتجديد</option><?php foreach (MEMBERSHIP_TYPES as $t): ?><option <?= $f['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
  <label class="inline-label">من <input type="date" name="from" value="<?= e($f['from']) ?>"></label>
  <label class="inline-label">إلى <input type="date" name="to" value="<?= e($f['to']) ?>"></label>
  <button class="btn" type="submit">تصفية</button>
  <?php if ($hasFilters): ?><a class="btn btn-ghost" href="<?= e(admin_url('members', ['status' => $f['status']])) ?>">مسح</a><?php endif; ?>
</form>

<?php if ($members): ?>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>المتقدم</th><th>رقم العضوية</th><th>نوع الطلب</th><th>الهاتف</th><th>المحافظة</th><th>الحالة</th><th>تاريخ الطلب</th></tr></thead>
  <tbody>
  <?php foreach ($members as $m): $d = json_decode($m['data'], true) ?: []; $renew = ($d['membership_type'] ?? '') === RENEWAL_TYPE; ?>
    <tr>
      <td class="cell-person"><a href="<?= e(admin_url('member', ['id' => $m['id']])) ?>"><img src="<?= e(member_photo_url($m)) ?>" alt="" loading="lazy" class="thumb-sm"><b><?= e($m['full_name']) ?></b></a></td>
      <td class="nowrap" dir="ltr"><?= e($m['membership_no']) ?></td>
      <td><?= $renew ? '<span class="badge badge-scheduled">تجديد' . (!empty($d['membership_number']) ? ' (' . e($d['membership_number']) . ')' : '') . '</span>' : e($d['membership_type'] ?? '') ?></td>
      <td class="nowrap" dir="ltr"><?= e($m['phone']) ?></td>
      <td><?= e($d['province'] ?? '') ?></td>
      <td><?= member_badge($m['status']) ?></td>
      <td class="nowrap muted"><?= e(ar_date($m['created_at'])) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?= pagination_html($pg, fn($n) => admin_url('members', array_filter($f) + ['page' => $n > 1 ? $n : null])) ?>
<?php else: ?>
<div class="empty-state">
  <h2><?= $hasFilters || $f['status'] ? 'لا توجد نتائج مطابقة' : 'لا توجد طلبات بعد' ?></h2>
  <p class="muted">رابط الاستمارة للمشاركة: <a href="<?= e(url('join')) ?>" target="_blank" dir="ltr"><?= e(full_url(url('join'))) ?></a></p>
</div>
<?php endif; ?>
<?php admin_footer();
