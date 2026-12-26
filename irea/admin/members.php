<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/_layout.php';
require __DIR__ . '/_members_query.php';
require_perm('members');

[$w, $params, $filters] = members_filter($_GET);
$total = (int) q("SELECT COUNT(*) FROM members WHERE $w", $params)->fetchColumn();
$p = paginate($total, 25, (int) ($_GET['page'] ?? 1));
$rows = q("SELECT * FROM members WHERE $w ORDER BY id DESC LIMIT {$p['limit']} OFFSET {$p['offset']}", $params)->fetchAll();
$counts = [];
foreach (q('SELECT status, COUNT(*) c FROM members GROUP BY status')->fetchAll() as $r) {
    $counts[$r['status']] = (int) $r['c'];
}
$status = $filters['status'] ?? '';

admin_header('طلبات العضوية', 'members');
?>
<div class="toolbar">
  <div class="tabs">
    <?php foreach (['' => ['الكل', array_sum($counts)], 'pending' => ['جديد', $counts['pending'] ?? 0], 'approved' => ['مقبول', $counts['approved'] ?? 0], 'rejected' => ['مرفوض', $counts['rejected'] ?? 0]] as $k => [$label, $n]): ?>
      <a class="<?= $status === $k ? 'active' : '' ?>" href="?<?= e(http_build_query(array_merge($filters, ['status' => $k]))) ?>"><?= e($label) ?> <small>(<?= $n ?>)</small></a>
    <?php endforeach; ?>
  </div>
  <?php if (can('export')): ?>
    <a class="btn btn-sun" href="<?= url('admin/export.php?' . http_build_query(array_merge($filters, ['download' => 1]))) ?>">⇩ تصدير النتائج إلى Excel</a>
  <?php endif; ?>
</div>

<form class="filter-bar" method="get">
  <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
  <input type="search" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="بحث بالاسم، الهاتف، البريد أو رقم العضوية">
  <label>من <input type="date" name="from" value="<?= e($filters['from'] ?? '') ?>"></label>
  <label>إلى <input type="date" name="to" value="<?= e($filters['to'] ?? '') ?>"></label>
  <button class="btn btn-primary">تصفية</button>
  <?php if ($filters): ?><a class="btn btn-ghost" href="<?= url('admin/members.php') ?>">مسح</a><?php endif; ?>
</form>

<section class="panel">
  <?php if (!$rows): ?>
    <p class="muted pad">لا توجد طلبات.</p>
  <?php else: ?>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th></th><th>الاسم</th><th>رقم العضوية</th><th>الهاتف</th><th>المحافظة</th><th>نوع العضوية</th><th>الحالة</th><th>تاريخ الطلب</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $m): $d = json_decode($m['data'], true) ?: []; ?>
      <tr>
        <td class="avatar-cell"><?php if ($m['photo']): ?><img src="<?= url('media.php?type=photo&id=' . $m['id']) ?>" alt="" loading="lazy"><?php endif; ?></td>
        <td><a class="strong" href="<?= url('admin/member.php?id=' . $m['id']) ?>"><?= e($m['full_name']) ?></a></td>
        <td dir="ltr" class="mono"><?= e($m['membership_no']) ?></td>
        <td dir="ltr"><?= e($m['phone']) ?></td>
        <td><?= e(field_display($d['governorate'] ?? '')) ?></td>
        <td><?= e(field_display($d['membership_type'] ?? '')) ?></td>
        <td><?= member_status_badge($m['status']) ?></td>
        <td class="nowrap"><?= e(ar_date($m['created_at'])) ?></td>
        <td class="actions">
          <a href="<?= url('admin/member.php?id=' . $m['id']) ?>">عرض</a>
          <?php if ($m['card_file']): ?><a href="<?= url('media.php?type=card&dl=1&id=' . $m['id']) ?>">البطاقة</a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
<?= pagination_links($p, $filters) ?>
<?php admin_footer(); ?>
