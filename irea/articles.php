<?php
require __DIR__ . '/includes/bootstrap.php';

$cat = trim((string) ($_GET['cat'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));
$authorId = (int) ($_GET['author'] ?? 0);
$author = $authorId ? q('SELECT id, name, bio FROM users WHERE id = ?', [$authorId])->fetch() : null;

$where = ["a.status = 'published'"];
$params = [];
if ($cat !== '') {
    $where[] = 'a.category = ?';
    $params[] = $cat;
}
if ($author) {
    $where[] = 'a.author_id = ?';
    $params[] = $author['id'];
}
if ($search !== '') {
    $where[] = '(a.title LIKE ? OR a.excerpt LIKE ? OR a.body LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
$w = implode(' AND ', $where);
$total = (int) q("SELECT COUNT(*) FROM articles a WHERE $w", $params)->fetchColumn();
$p = paginate($total, 10, (int) ($_GET['page'] ?? 1));
$articles = q("SELECT a.*, u.name AS author FROM articles a LEFT JOIN users u ON u.id = a.author_id WHERE $w
               ORDER BY a.published_at DESC LIMIT {$p['limit']} OFFSET {$p['offset']}", $params)->fetchAll();
$mostRead = q("SELECT a.id, a.title, u.name AS author FROM articles a LEFT JOIN users u ON u.id = a.author_id
               WHERE a.status = 'published' ORDER BY a.views DESC LIMIT 5")->fetchAll();

if ($author) {
    $heading = $author['name'];
    $sub = $author['bio'] ?: 'كل المقالات المنشورة للكاتب.';
} elseif ($search !== '') {
    $heading = 'نتائج البحث: «' . $search . '»';
    $sub = $total . ' نتيجة';
} elseif ($cat !== '') {
    $heading = $cat;
    $sub = 'أحدث المقالات في قسم ' . $cat . '.';
} else {
    $heading = 'كل المقالات';
    $sub = 'أرشيف المقالات من الأحدث إلى الأقدم.';
}

$pageTitle = $heading;
$active = 'articles';
$activeCat = $cat;
require __DIR__ . '/includes/layout/header.php';
?>
<header class="container page-head">
  <?php if ($author): ?>
    <div class="author-head">
      <span class="avatar-lg"><?= e(initial($author['name'])) ?></span>
      <div>
        <span class="kicker">الكاتب</span>
        <h1><?= e($heading) ?></h1>
        <p><?= e($sub) ?></p>
      </div>
    </div>
  <?php else: ?>
    <?php if ($cat !== ''): ?><span class="kicker">قسم</span><?php endif; ?>
    <h1><?= e($heading) ?></h1>
    <p><?= e($sub) ?></p>
  <?php endif; ?>
  <form class="inline-search" method="get">
    <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
    <?php if ($author): ?><input type="hidden" name="author" value="<?= (int) $author['id'] ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="ابحث في <?= $cat !== '' ? e($cat) : 'المقالات' ?>…" aria-label="بحث">
    <button class="btn btn-dark">بحث</button>
  </form>
</header>

<div class="container with-sidebar">
  <div class="list-main">
    <?php if (!$articles): ?>
      <div class="empty-state"><p>لا توجد مقالات مطابقة.</p></div>
    <?php else: ?>
      <?php foreach ($articles as $a): ?>
        <article class="story-list">
          <a href="<?= article_url($a) ?>" class="story-list-media"><?= article_thumb($a, 'thumb ratio-card') ?></a>
          <div>
            <a class="kicker" href="<?= url('articles.php?cat=' . urlencode($a['category'])) ?>"><?= e($a['category']) ?></a>
            <h2 class="headline-md"><a href="<?= article_url($a) ?>"><?= e($a['title']) ?></a></h2>
            <p class="summary"><?= e($a['excerpt'] ?: str_excerpt($a['body'], 200)) ?></p>
            <?= byline($a) ?>
          </div>
        </article>
      <?php endforeach; ?>
      <?= pagination_links($p, array_filter(['cat' => $cat, 'q' => $search, 'author' => $author['id'] ?? null])) ?>
    <?php endif; ?>
  </div>

  <aside class="sidebar">
    <?php if ($mostRead): ?>
    <div class="most-read">
      <h2 class="rule-title"><span>الأكثر قراءة</span></h2>
      <ol>
        <?php foreach ($mostRead as $a): ?>
          <li><a href="<?= article_url($a) ?>"><?= e($a['title']) ?></a><span class="meta"><?= e($a['author'] ?? '') ?></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <?php endif; ?>
    <div class="side-join">
      <h3>انضم إلينا</h3>
      <p>سجّل عضويتك واحصل على بطاقة عضوية رقمية فوراً.</p>
      <a class="btn btn-accent btn-block" href="<?= url('membership.php') ?>">احصل على العضوية</a>
    </div>
  </aside>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
