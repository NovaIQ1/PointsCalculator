<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/_layout.php';
$u = require_login();

$stats = [];
if (can('members')) {
    $stats[] = ['إجمالي الأعضاء', (int) q("SELECT COUNT(*) FROM members WHERE status <> 'rejected'")->fetchColumn(), 'members.php'];
    $stats[] = ['طلبات جديدة', (int) q("SELECT COUNT(*) FROM members WHERE status = 'pending'")->fetchColumn(), 'members.php?status=pending'];
    $stats[] = ['طلبات هذا الشهر', (int) q("SELECT COUNT(*) FROM members WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn(), 'members.php'];
}
if (can('articles')) {
    $mine = can('articles_publish') ? '' : ' AND author_id = ' . (int) $u['id'];
    $stats[] = ['مقالات منشورة', (int) q("SELECT COUNT(*) FROM articles WHERE status = 'published'$mine")->fetchColumn(), 'articles.php?status=published'];
    $stats[] = ['بانتظار المراجعة', (int) q("SELECT COUNT(*) FROM articles WHERE status = 'pending'$mine")->fetchColumn(), 'articles.php?status=pending'];
}

$recentMembers = can('members') ? q('SELECT id, membership_no, full_name, phone, status, created_at FROM members ORDER BY id DESC LIMIT 8')->fetchAll() : [];
$recentArticles = can('articles')
    ? q('SELECT a.id, a.title, a.status, a.updated_at, u.name AS author FROM articles a LEFT JOIN users u ON u.id = a.author_id'
        . (can('articles_publish') ? '' : ' WHERE a.author_id = ' . (int) $u['id']) . ' ORDER BY a.updated_at DESC LIMIT 6')->fetchAll()
    : [];

admin_header('لوحة المعلومات', 'dashboard');
?>
<p class="welcome">أهلاً <?= e($u['name']) ?> 👋</p>

<?php if ($stats): ?>
<div class="stats">
  <?php foreach ($stats as [$label, $value, $href]): ?>
    <a class="stat" href="<?= url('admin/' . $href) ?>"><span><?= e($label) ?></span><strong><?= number_format($value) ?></strong></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="quick">
  <?php if (can('articles')): ?><a class="btn btn-primary" href="<?= url('admin/article-edit.php') ?>">+ مقال جديد</a><?php endif; ?>
  <?php if (can('export')): ?><a class="btn btn-sun" href="<?= url('admin/export.php') ?>">⇩ تصدير الأعضاء إلى Excel</a><?php endif; ?>
  <?php if (is_admin()): ?><a class="btn btn-light" href="<?= url('admin/user-edit.php') ?>">+ إضافة مستخدم</a><?php endif; ?>
</div>

<div class="grid-2">
  <?php if ($recentMembers): ?>
  <section class="panel">
    <div class="panel-head"><h2>آخر طلبات العضوية</h2><a href="<?= url('admin/members.php') ?>">عرض الكل</a></div>
    <table class="table">
      <thead><tr><th>الاسم</th><th>رقم العضوية</th><th>الحالة</th><th>التاريخ</th></tr></thead>
      <tbody>
      <?php foreach ($recentMembers as $m): ?>
        <tr onclick="location.href='<?= url('admin/member.php?id=' . $m['id']) ?>'" class="clickable">
          <td><?= e($m['full_name']) ?></td><td dir="ltr"><?= e($m['membership_no']) ?></td>
          <td><?= member_status_badge($m['status']) ?></td><td class="nowrap"><?= e(ar_date($m['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php endif; ?>

  <?php if (can('articles')): ?>
  <section class="panel">
    <div class="panel-head"><h2>آخر المقالات</h2><a href="<?= url('admin/articles.php') ?>">عرض الكل</a></div>
    <?php if (!$recentArticles): ?>
      <p class="muted pad">لا توجد مقالات بعد. <a href="<?= url('admin/article-edit.php') ?>">اكتب أول مقال</a></p>
    <?php else: ?>
    <table class="table">
      <thead><tr><th>العنوان</th><th>الكاتب</th><th>الحالة</th></tr></thead>
      <tbody>
      <?php foreach ($recentArticles as $a): ?>
        <tr onclick="location.href='<?= url('admin/article-edit.php?id=' . $a['id']) ?>'" class="clickable">
          <td><?= e($a['title']) ?></td><td><?= e($a['author'] ?? '—') ?></td><td><?= status_badge($a['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>
<?php admin_footer(); ?>
