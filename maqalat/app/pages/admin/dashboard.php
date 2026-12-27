<?php
/** الصفحة الرئيسية للوحة التحكم */
$u = current_user();
$stats = [];
if (can('posts.write')) {
    $mine = can('posts.all') ? '' : ' AND author_id = ' . (int) $u['id'];
    $stats[] = ['مقالات منشورة', (int) q_value("SELECT COUNT(*) FROM posts WHERE status = 'published' AND published_at <= NOW()" . $mine), admin_url('posts', ['status' => 'published'])];
    $stats[] = ['مسودات', (int) q_value("SELECT COUNT(*) FROM posts WHERE status = 'draft'" . $mine), admin_url('posts', ['status' => 'draft'])];
    $stats[] = ['مجموع القراءات', (int) q_value('SELECT COALESCE(SUM(views), 0) FROM posts WHERE 1' . $mine), null];
}
if (can('members.view')) {
    $stats[] = ['طلبات انتماء جديدة', (int) q_value("SELECT COUNT(*) FROM members WHERE status = 'pending'"), admin_url('members', ['status' => 'pending'])];
    $stats[] = ['أعضاء في السجل', (int) q_value("SELECT COUNT(*) FROM members WHERE source <> 'form' OR status = 'approved'"), admin_url('registry')];
}

$todo = [];
if (can('posts.all') && ($n = (int) q_value("SELECT COUNT(*) FROM posts WHERE status = 'pending'"))) {
    $todo[] = [$n . ' مقال بانتظار موافقتك قبل النشر', admin_url('posts', ['status' => 'pending']), 'pen'];
}
if (can('members.view') && ($n = (int) q_value("SELECT COUNT(*) FROM members WHERE status = 'pending'"))) {
    $todo[] = [$n . ' طلب انتماء/تجديد بانتظار القبول', admin_url('members', ['status' => 'pending']), 'users'];
}
if (is_admin() && !setting('notify_email')) {
    $todo[] = ['أضف بريدك في الإعدادات ليصلك إشعار بكل عضو جديد', admin_url('settings'), 'mail'];
}
if (is_admin() && !q_value('SELECT COUNT(*) FROM categories')) {
    $todo[] = ['أنشئ أقسام الموقع', admin_url('categories'), 'list'];
}

$recentPosts = can('posts.write')
    ? q_all(post_select() . (can('posts.all') ? '' : ' WHERE p.author_id = ' . (int) $u['id']) . ' ORDER BY p.updated_at DESC LIMIT 6')
    : [];
$recentMembers = can('members.view') ? q_all("SELECT * FROM members WHERE source = 'form' ORDER BY id DESC LIMIT 6") : [];
$activity = is_admin() ? q_all('SELECT a.*, u.name AS user_name FROM activity a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 10') : [];

$hour = (int) date('G');
$greet = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
admin_header('الرئيسية', 'dashboard', can('posts.write') ? '<a class="btn btn-primary" href="' . e(admin_url('post-edit')) . '">' . admin_icon('plus') . ' مقال جديد</a>' : '');
?>
<section class="welcome">
  <div>
    <h2><?= $greet ?>، <?= e(explode(' ', $u['name'])[0]) ?></h2>
    <p class="muted"><?= e(ar_today()) ?></p>
  </div>
</section>

<?php if ($todo): ?>
<section class="todo">
  <?php foreach ($todo as [$text, $link, $ico]): ?>
    <a class="todo-item" href="<?= e($link) ?>"><?= admin_icon($ico) ?><span><?= e($text) ?></span><?= icon('arrow', 'icon-sm') ?></a>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($stats): ?>
<section class="stat-row">
  <?php foreach ($stats as [$label, $value, $link]): ?>
    <?php $tag = $link ? 'a href="' . e($link) . '"' : 'div'; ?>
    <<?= $tag ?> class="stat-tile"><span class="stat-label"><?= e($label) ?></span><b class="stat-value"><?= ar_num($value) ?></b></<?= $link ? 'a' : 'div' ?>>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<div class="dash-grid">
  <?php if ($recentPosts): ?>
  <section class="panel">
    <header class="panel-head"><h2>آخر المقالات</h2><a href="<?= e(admin_url('posts')) ?>">الكل</a></header>
    <ul class="row-list">
      <?php foreach ($recentPosts as $p): ?>
        <li><a href="<?= e(admin_url('post-edit', ['id' => $p['id']])) ?>"><b><?= e($p['title']) ?></b><small><?= e($p['author_name'] ?? '—') ?> · <?= e(time_ago($p['updated_at'])) ?></small></a><?= status_badge($p) ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php if (can('members.view')): ?>
  <section class="panel">
    <header class="panel-head"><h2>آخر طلبات الانتماء</h2><a href="<?= e(admin_url('members')) ?>">الكل</a></header>
    <?php if ($recentMembers): ?>
    <ul class="row-list">
      <?php foreach ($recentMembers as $m): ?>
        <li><a href="<?= e(admin_url('member', ['id' => $m['id']])) ?>"><b><?= e($m['full_name']) ?></b><small dir="ltr" class="ltr-start"><?= e($m['membership_no']) ?></small></a><?= member_badge($m['status']) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?><p class="muted pad">لا توجد طلبات بعد. شارك رابط الاستمارة: <a href="<?= e(url('join')) ?>" target="_blank" dir="ltr"><?= e(full_url(url('join'))) ?></a></p><?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($activity): ?>
  <section class="panel panel-wide">
    <header class="panel-head"><h2>آخر النشاطات</h2></header>
    <ul class="activity">
      <?php foreach ($activity as $a): ?>
        <li><span class="act-dot"></span><p><b><?= e($a['user_name'] ?? 'زائر') ?></b> <?= e($a['action']) ?><?php if ($a['details']): ?>: <?= $a['link'] ? '<a href="' . e($a['link']) . '">' . e($a['details']) . '</a>' : e($a['details']) ?><?php endif; ?></p><time><?= e(time_ago($a['created_at'])) ?></time></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
</div>
<?php admin_footer();
