<?php
require __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$article = q('SELECT a.*, u.name AS author FROM articles a LEFT JOIN users u ON u.id = a.author_id WHERE a.id = ?', [$id])->fetch();

// المسودات تظهر فقط لمن يملك صلاحية المقالات (للمعاينة)
if (!$article || ($article['status'] !== 'published' && !can('articles'))) {
    http_response_code(404);
    $pageTitle = 'الصفحة غير موجودة';
    require __DIR__ . '/includes/layout/header.php';
    echo '<section class="section"><div class="container empty-state"><h1>المقال غير موجود</h1><p><a class="btn btn-forest" href="' . url('articles.php') . '">العودة إلى المقالات</a></p></div></section>';
    require __DIR__ . '/includes/layout/footer.php';
    exit;
}

if ($article['status'] === 'published' && empty($_SESSION['viewed'][$id])) {
    q('UPDATE articles SET views = views + 1 WHERE id = ?', [$id]);
    $_SESSION['viewed'][$id] = true;
}

$related = q("SELECT * FROM articles WHERE status = 'published' AND id <> ? ORDER BY (category = ?) DESC, published_at DESC LIMIT 3", [$id, $article['category']])->fetchAll();

$pageTitle = $article['title'];
$active = 'articles';
$metaDescription = $article['excerpt'] ?: str_excerpt($article['body'], 160);
$ogImage = $article['cover_image'] ? full_url('uploads/articles/' . $article['cover_image']) : null;
require __DIR__ . '/includes/layout/header.php';
?>
<article class="article">
  <header class="article-head">
    <div class="container narrow">
      <?php if ($article['status'] !== 'published'): ?><div class="alert alert-warning">معاينة — هذا المقال غير منشور بعد.</div><?php endif; ?>
      <a class="tag" href="<?= url('articles.php?cat=' . urlencode($article['category'])) ?>"><?= e($article['category']) ?></a>
      <h1><?= e($article['title']) ?></h1>
      <div class="meta">
        <?php if ($article['author']): ?><span><?= e($article['author']) ?></span><?php endif; ?>
        <span><?= e(ar_date($article['published_at'] ?? $article['created_at'])) ?></span>
        <span><?= number_format((int) $article['views']) ?> مشاهدة</span>
      </div>
    </div>
  </header>
  <?php if ($article['cover_image']): ?>
    <div class="container narrow"><img class="article-cover" src="<?= e(upload_url('articles/' . $article['cover_image'])) ?>" alt=""></div>
  <?php endif; ?>
  <div class="container narrow">
    <div class="prose article-body"><?= $article['body'] /* تم تنظيفه عند الحفظ */ ?></div>
    <div class="share">
      <span>شارك المقال:</span>
      <?php $shareUrl = urlencode(full_url('article.php?id=' . $id)); $shareText = urlencode($article['title']); ?>
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>" target="_blank" rel="noopener">فيسبوك</a>
      <a href="https://twitter.com/intent/tweet?url=<?= $shareUrl ?>&text=<?= $shareText ?>" target="_blank" rel="noopener">X</a>
      <a href="https://wa.me/?text=<?= $shareText ?>%20<?= $shareUrl ?>" target="_blank" rel="noopener">واتساب</a>
      <a href="https://t.me/share/url?url=<?= $shareUrl ?>&text=<?= $shareText ?>" target="_blank" rel="noopener">تيليگرام</a>
    </div>
  </div>
</article>

<?php if ($related): ?>
<section class="section section-paper">
  <div class="container">
    <div class="section-head"><h2>مقالات ذات صلة</h2></div>
    <div class="card-grid">
      <?php foreach ($related as $a): ?>
        <?php include __DIR__ . '/includes/layout/article-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
