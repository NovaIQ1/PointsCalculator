<?php
require __DIR__ . '/includes/bootstrap.php';

$cat = trim((string) ($_GET['cat'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));
$where = ["status = 'published'"];
$params = [];
if ($cat !== '') {
    $where[] = 'category = ?';
    $params[] = $cat;
}
if ($search !== '') {
    $where[] = '(title LIKE ? OR body LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereSql = implode(' AND ', $where);
$total = (int) q("SELECT COUNT(*) FROM articles WHERE $whereSql", $params)->fetchColumn();
$p = paginate($total, 9, (int) ($_GET['page'] ?? 1));
$articles = q("SELECT * FROM articles WHERE $whereSql ORDER BY published_at DESC LIMIT {$p['limit']} OFFSET {$p['offset']}", $params)->fetchAll();

$pageTitle = 'المقالات والأخبار';
$active = 'articles';
require __DIR__ . '/includes/layout/header.php';
?>
<section class="page-hero">
  <div class="container">
    <span class="kicker kicker-light">المدوّنة</span>
    <h1>المقالات والأخبار</h1>
    <p>آخر أخبار الجمعية ومقالات المختصين في مجالات الطاقة المتجددة.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="filters">
      <div class="chips">
        <a class="chip<?= $cat === '' ? ' active' : '' ?>" href="<?= url('articles.php') ?>">الكل</a>
        <?php foreach (article_categories() as $c): ?>
          <a class="chip<?= $cat === $c ? ' active' : '' ?>" href="?<?= e(http_build_query(['cat' => $c])) ?>"><?= e($c) ?></a>
        <?php endforeach; ?>
      </div>
      <form class="search" method="get">
        <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="ابحث في المقالات…" aria-label="بحث">
        <button class="btn btn-forest btn-sm">بحث</button>
      </form>
    </div>

    <?php if (!$articles): ?>
      <div class="empty-state"><p>لا توجد مقالات مطابقة.</p></div>
    <?php else: ?>
      <div class="card-grid">
        <?php foreach ($articles as $a): ?>
          <?php include __DIR__ . '/includes/layout/article-card.php'; ?>
        <?php endforeach; ?>
      </div>
      <?= pagination_links($p, array_filter(['cat' => $cat, 'q' => $search])) ?>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
