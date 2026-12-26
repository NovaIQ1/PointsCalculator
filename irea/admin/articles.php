<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/_layout.php';
$u = require_perm('articles');
$canAll = can('articles_publish');

// حذف
if (is_post() && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $a = q('SELECT * FROM articles WHERE id = ?', [(int) $_POST['id']])->fetch();
    if ($a && ($canAll || ((int) $a['author_id'] === (int) $u['id'] && $a['status'] !== 'published'))) {
        q('DELETE FROM articles WHERE id = ?', [$a['id']]);
        if ($a['cover_image'] && is_file(APP_ROOT . '/uploads/articles/' . $a['cover_image'])) {
            @unlink(APP_ROOT . '/uploads/articles/' . $a['cover_image']);
        }
        flash('success', 'تم حذف المقال.');
    } else {
        flash('error', 'لا يمكنك حذف هذا المقال.');
    }
    redirect('admin/articles.php');
}

$status = $_GET['status'] ?? '';
$search = trim((string) ($_GET['q'] ?? ''));
$where = ['1=1'];
$params = [];
if (!$canAll) {
    $where[] = 'a.author_id = ?';
    $params[] = $u['id'];
}
if (in_array($status, ['draft', 'pending', 'published'], true)) {
    $where[] = 'a.status = ?';
    $params[] = $status;
}
if ($search !== '') {
    $where[] = 'a.title LIKE ?';
    $params[] = "%$search%";
}
$w = implode(' AND ', $where);
$total = (int) q("SELECT COUNT(*) FROM articles a WHERE $w", $params)->fetchColumn();
$p = paginate($total, 20, (int) ($_GET['page'] ?? 1));
$rows = q("SELECT a.*, u.name AS author FROM articles a LEFT JOIN users u ON u.id = a.author_id WHERE $w ORDER BY a.updated_at DESC LIMIT {$p['limit']} OFFSET {$p['offset']}", $params)->fetchAll();

admin_header('المقالات', 'articles');
?>
<div class="toolbar">
  <div class="tabs">
    <?php foreach (['' => 'الكل', 'published' => 'منشور', 'pending' => 'بانتظار المراجعة', 'draft' => 'مسودات'] as $k => $label): ?>
      <a class="<?= $status === $k ? 'active' : '' ?>" href="?<?= e(http_build_query(array_filter(['status' => $k, 'q' => $search]))) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <form class="inline-search" method="get">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="بحث بالعنوان…">
  </form>
  <a class="btn btn-primary" href="<?= url('admin/article-edit.php') ?>">+ مقال جديد</a>
</div>

<?php if (!$canAll): ?>
  <p class="hint">المقالات التي تكتبها تُرسل للمراجعة، وتظهر في الموقع بعد موافقة المدير.</p>
<?php endif; ?>

<section class="panel">
  <?php if (!$rows): ?>
    <p class="muted pad">لا توجد مقالات.</p>
  <?php else: ?>
  <table class="table">
    <thead><tr><th></th><th>العنوان</th><th>التصنيف</th><th>الكاتب</th><th>الحالة</th><th>المشاهدات</th><th>آخر تعديل</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $a): ?>
      <tr>
        <td class="thumb-cell"><?php if ($a['cover_image']): ?><img src="<?= e(upload_url('articles/' . $a['cover_image'])) ?>" alt=""><?php endif; ?></td>
        <td><a class="strong" href="<?= url('admin/article-edit.php?id=' . $a['id']) ?>"><?= e($a['title']) ?></a><?= $a['is_featured'] ? ' <span class="pill pill-amber">مميز</span>' : '' ?></td>
        <td><?= e($a['category']) ?></td>
        <td><?= e($a['author'] ?? '—') ?></td>
        <td><?= status_badge($a['status']) ?></td>
        <td><?= number_format((int) $a['views']) ?></td>
        <td><?= e(ar_date($a['updated_at'])) ?></td>
        <td class="actions">
          <a href="<?= url('article.php?id=' . $a['id']) ?>" target="_blank">عرض</a>
          <a href="<?= url('admin/article-edit.php?id=' . $a['id']) ?>">تعديل</a>
          <?php if ($canAll || ($a['status'] !== 'published' && (int) $a['author_id'] === (int) $u['id'])): ?>
          <form method="post" onsubmit="return confirm('حذف هذا المقال نهائياً؟')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $a['id'] ?>">
            <button class="link-btn danger">حذف</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?= pagination_links($p, array_filter(['status' => $status, 'q' => $search])) ?>
<?php admin_footer(); ?>
