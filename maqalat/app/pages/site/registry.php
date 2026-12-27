<?php
/** سجل الأعضاء — صفحة مخفية (غير موجودة في القوائم ولا تُفهرس) للبحث عن الأعضاء برقم العضوية أو الاسم */
$q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 80));
$listAll = opt('registry_list_all') === '1';
$norm = static function (string $s): string {
    $s = latin_digits($s);
    return strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ـ' => '']);
};
$where = "status = 'approved' AND in_registry = 1";
$args = [];
if ($q !== '') {
    $needle = $norm($q);
    $like = '%' . addcslashes($needle, '%_\\') . '%';
    $col = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(full_name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي'), 'ـ', '')";
    $where .= " AND ($col LIKE ? OR membership_no = ? OR membership_no LIKE ?)";
    array_push($args, $like, strtoupper($needle), '%-' . addcslashes($needle, '%_\\'));
}
$rows = [];
$pg = null;
if ($q !== '' || $listAll) {
    $total = (int) q_value("SELECT COUNT(*) FROM members WHERE $where", $args);
    $pg = paginate($total, 50);
    $rows = q_all("SELECT membership_no, full_name, role_title, status, expires_at FROM members WHERE $where ORDER BY member_seq IS NULL, member_seq, id LIMIT 50 OFFSET {$pg['offset']}", $args);
}
site_header(['title' => 'سجل الأعضاء', 'active' => '', 'noindex' => true]);
page_hero('سجل الأعضاء', 'البحث عن الأعضاء برقم العضوية أو الاسم.', 'سجل الأعضاء');
?>
<div class="wrap registry">
  <form class="registry-search" method="get" action="<?= e(registry_url()) ?>" role="search">
    <?php if (!pretty_urls()): ?><input type="hidden" name="r" value="<?= e(registry_slug()) ?>"><?php endif; ?>
    <?= icon('search') ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="اكتب الاسم أو رقم العضوية" aria-label="الاسم أو رقم العضوية" autocomplete="off">
    <button class="btn btn-primary" type="submit">بحث</button>
  </form>
  <?php if ($n = opt('registry_note')): ?><div class="alert alert-warning registry-note"><?= nl2br(e($n)) ?></div><?php endif; ?>

  <?php if ($q !== '' || $listAll): ?>
    <p class="registry-count"><?= $q !== '' ? 'نتائج البحث عن «' . e($q) . '»: ' : 'عدد الأعضاء في السجل: ' ?><b><?= ar_num($pg['total']) ?></b></p>
    <?php if ($rows): ?>
    <div class="table-wrap">
      <table class="registry-table">
        <thead><tr><th scope="col">رقم العضوية</th><th scope="col">الاسم</th><th scope="col">الصفة</th><th scope="col">حالة العضوية</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): [$label, $cls] = membership_state($r); ?>
            <tr><td dir="ltr" class="num"><?= e($r['membership_no']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['role_title'] ?: '—') ?></td><td><span class="state state-<?= $cls ?>"><?= e($label) ?></span></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= pagination_html($pg, fn($n) => registry_url(array_filter(['q' => $q, 'page' => $n > 1 ? $n : null]))) ?>
    <?php else: ?>
      <div class="empty-block"><?= icon('users', 'icon-xl') ?><h2>لا توجد نتائج مطابقة</h2><p>تأكد من كتابة الاسم أو رقم العضوية بشكل صحيح.</p></div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php site_footer();
