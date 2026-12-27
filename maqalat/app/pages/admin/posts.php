<?php
/** قائمة المقالات */
$u = current_user();
$all = can('posts.all');

/** هل يستطيع المستخدم حذف هذا المقال؟ */
$canDelete = fn(array $p) => $all || ((int) $p['author_id'] === (int) $u['id'] && ($p['status'] !== 'published' || can('posts.publish')));

// الموافقة السريعة أو الرفض من القائمة (للمدير العام والمحررين)
if (is_post() && $all && in_array($_POST['action'] ?? '', ['approve', 'reject'], true)) {
    csrf_verify();
    $post = q_row("SELECT * FROM posts WHERE id = ? AND status = 'pending'", [(int) ($_POST['id'] ?? 0)]);
    if ($post && $_POST['action'] === 'approve') {
        q("UPDATE posts SET status = 'published', published_at = COALESCE(published_at, NOW()) WHERE id = ?", [$post['id']]);
        log_activity('وافق على مقال ونشره', $post['title'], admin_url('post-edit', ['id' => $post['id']]));
        flash('success', 'تمت الموافقة على «' . $post['title'] . '» ونُشر في الموقع.');
    } elseif ($post) {
        q("UPDATE posts SET status = 'draft' WHERE id = ?", [$post['id']]);
        log_activity('رفض مقالاً وأعاده لكاتبه', $post['title'], admin_url('post-edit', ['id' => $post['id']]));
        flash('success', 'رُفض «' . $post['title'] . '» وأُعيد إلى كاتبه كمسودة.');
    }
    redirect(admin_url('posts', ['status' => $_POST['back'] ?? '']));
}

if (is_post() && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $post = q_row('SELECT * FROM posts WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    if ($post && $canDelete($post)) {
        q('DELETE FROM posts WHERE id = ?', [$post['id']]);
        delete_public_file($post['cover']);
        log_activity('حذف مقالاً', $post['title']);
        flash('success', 'حُذف المقال «' . $post['title'] . '».');
    } else {
        flash('error', 'لا يمكنك حذف هذا المقال.');
    }
    redirect(admin_url('posts'));
}

$status = (string) ($_GET['status'] ?? '');
$q = trim((string) ($_GET['q'] ?? ''));
$catId = (int) ($_GET['cat'] ?? 0);
$scope = $all ? '1=1' : 'p.author_id = ' . (int) $u['id'];

$tabs = [
    ''          => ['الكل', ''],
    'published' => ['منشور', "p.status = 'published' AND p.published_at <= NOW()"],
    'scheduled' => ['مجدول', "p.status = 'published' AND p.published_at > NOW()"],
    'pending'   => ['بانتظار الموافقة', "p.status = 'pending'"],
    'draft'     => ['مسودات', "p.status = 'draft'"],
];
if (!isset($tabs[$status])) {
    $status = '';
}
$where = [$scope];
$args = [];
if ($tabs[$status][1]) {
    $where[] = $tabs[$status][1];
}
if ($q !== '') {
    $where[] = 'p.title LIKE ?';
    $args[] = '%' . addcslashes($q, '%_\\') . '%';
}
if ($catId) {
    $where[] = 'p.category_id = ?';
    $args[] = $catId;
}
$whereSql = implode(' AND ', $where);
$total = (int) q_value("SELECT COUNT(*) FROM posts p WHERE {$whereSql}", $args);
$pg = paginate($total, 20);
$posts = q_all(post_select() . " WHERE {$whereSql} ORDER BY (p.status = 'pending') DESC, COALESCE(p.published_at, p.updated_at) DESC, p.id DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}", $args);
$counts = [];
foreach ($tabs as $k => [, $cond]) {
    $counts[$k] = (int) q_value("SELECT COUNT(*) FROM posts p WHERE {$scope}" . ($cond ? " AND {$cond}" : ''));
}
$filters = ['status' => $status, 'q' => $q, 'cat' => $catId ?: null];

admin_header($all ? 'المقالات' : 'مقالاتي', 'posts', '<a class="btn btn-primary" href="' . e(admin_url('post-edit')) . '">' . admin_icon('plus') . ' مقال جديد</a>');
?>
<nav class="tabs" aria-label="حالة المقال">
  <?php foreach ($tabs as $k => [$label]): ?>
    <a href="<?= e(admin_url('posts', ['status' => $k] + array_diff_key($filters, ['status' => 1]))) ?>" class="<?= $status === $k ? 'is-active' : '' ?>"><?= e($label) ?> <em><?= $counts[$k] ?></em></a>
  <?php endforeach; ?>
</nav>

<form class="filter-bar" method="get" action="<?= e(base_path() . '/admin/') ?>">
  <input type="hidden" name="p" value="posts">
  <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث بعنوان المقال…" aria-label="بحث">
  <select name="cat" aria-label="القسم">
    <option value="">كل الأقسام</option>
    <?php foreach (categories() as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $catId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">تصفية</button>
  <?php if ($q || $catId): ?><a class="btn btn-ghost" href="<?= e(admin_url('posts', ['status' => $status])) ?>">مسح</a><?php endif; ?>
</form>

<?php if ($posts): ?>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>العنوان</th><th>القسم</th><?php if ($all): ?><th>الكاتب</th><?php endif; ?><th>الحالة</th><th>التاريخ</th><th class="num">القراءات</th><th><span class="sr-only">إجراءات</span></th></tr></thead>
  <tbody>
  <?php foreach ($posts as $p): ?>
    <tr>
      <td class="cell-title"><a href="<?= e(admin_url('post-edit', ['id' => $p['id']])) ?>"><?= e($p['title']) ?></a><?php if ($p['is_featured']): ?> <span class="badge badge-featured">مثبّت في الرئيسية</span><?php endif; ?></td>
      <td><?= $p['cat_name'] ? '<span class="cat-tag" style="--c:' . e($p['cat_color']) . '">' . e($p['cat_name']) . '</span>' : '<span class="muted">—</span>' ?></td>
      <?php if ($all): ?><td class="nowrap"><?= e($p['author_name'] ?? '—') ?></td><?php endif; ?>
      <td><?= status_badge($p) ?></td>
      <td class="nowrap muted"><?= e($p['published_at'] ? ar_date($p['published_at']) : time_ago($p['updated_at'])) ?></td>
      <td class="num"><?= ar_num((int) $p['views']) ?></td>
      <td class="row-actions">
        <?php if ($all && $p['status'] === 'pending'): ?>
        <form method="post" class="quick-review"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="back" value="<?= e($status) ?>">
          <button class="btn btn-sm btn-success" name="action" value="approve" title="موافقة ونشر"><?= icon('check') ?> موافقة</button>
          <button class="btn btn-sm btn-danger-soft" name="action" value="reject" title="رفض وإعادة للكاتب" data-confirm-btn="رفض المقال وإعادته لكاتبه كمسودة؟">رفض</button>
        </form>
        <?php endif; ?>
        <a href="<?= e(post_url($p)) ?>" target="_blank" title="عرض"><?= icon('eye') ?></a>
        <a href="<?= e(admin_url('post-edit', ['id' => $p['id']])) ?>" title="تحرير"><?= icon('pen') ?></a>
        <?php if ($canDelete($p)): ?>
        <form method="post" data-confirm="حذف المقال «<?= e($p['title']) ?>» نهائياً؟"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button type="submit" class="danger" title="حذف"><?= admin_icon('trash') ?></button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?= pagination_html($pg, fn($n) => admin_url('posts', $filters + ['page' => $n > 1 ? $n : null])) ?>
<?php else: ?>
<div class="empty-state">
  <h2><?= $q || $catId || $status ? 'لا توجد مقالات مطابقة' : 'لم تكتب أي مقال بعد' ?></h2>
  <p class="muted">ابدأ بكتابة مقالك الأول، يمكنك حفظه كمسودة والعودة إليه لاحقاً.</p>
  <a class="btn btn-primary" href="<?= e(admin_url('post-edit')) ?>"><?= admin_icon('plus') ?> مقال جديد</a>
</div>
<?php endif; ?>
<?php admin_footer();
