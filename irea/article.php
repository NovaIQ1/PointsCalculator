<?php
require __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$article = q('SELECT a.*, u.name AS author, u.bio AS author_bio FROM articles a LEFT JOIN users u ON u.id = a.author_id WHERE a.id = ?', [$id])->fetch();

// المسودات تظهر فقط لمن يملك صلاحية المقالات (للمعاينة)
if (!$article || ($article['status'] !== 'published' && !can('articles'))) {
    http_response_code(404);
    $pageTitle = 'الصفحة غير موجودة';
    unset($article);
    require __DIR__ . '/includes/layout/header.php';
    echo '<section class="container section"><div class="empty-state"><h1>المقال غير موجود</h1><p><a class="btn btn-dark" href="' . url('articles.php') . '">العودة إلى المقالات</a></p></div></section>';
    require __DIR__ . '/includes/layout/footer.php';
    exit;
}

if ($article['status'] === 'published' && empty($_SESSION['viewed'][$id])) {
    q('UPDATE articles SET views = views + 1 WHERE id = ?', [$id]);
    $_SESSION['viewed'][$id] = true;
    $article['views']++;
}

$related = q("SELECT a.*, u.name AS author FROM articles a LEFT JOIN users u ON u.id = a.author_id
              WHERE a.status = 'published' AND a.id <> ? ORDER BY (a.category = ?) DESC, a.published_at DESC LIMIT 3",
    [$id, $article['category']])->fetchAll();
$moreByAuthor = $article['author_id']
    ? (int) q("SELECT COUNT(*) FROM articles WHERE status = 'published' AND author_id = ?", [$article['author_id']])->fetchColumn()
    : 0;

$pageTitle = $article['title'];
$active = 'articles';
$activeCat = $article['category'];
$metaDescription = $article['excerpt'] ?: str_excerpt($article['body'], 160);
$ogImage = $article['cover_image'] ? full_url('uploads/articles/' . $article['cover_image']) : null;
$shareUrl = urlencode(full_url('article.php?id=' . $id));
$shareText = urlencode($article['title']);
require __DIR__ . '/includes/layout/header.php';
?>
<article class="article" data-progress>
  <header class="article-head container narrow">
    <?php if ($article['status'] !== 'published'): ?><div class="alert alert-warning">معاينة — هذا المقال غير منشور بعد.</div><?php endif; ?>
    <a class="kicker" href="<?= url('articles.php?cat=' . urlencode($article['category'])) ?>"><?= e($article['category']) ?></a>
    <h1 class="article-title"><?= e($article['title']) ?></h1>
    <?php if ($article['excerpt']): ?><p class="article-dek"><?= e($article['excerpt']) ?></p><?php endif; ?>
    <div class="article-meta">
      <?php if ($article['author']): ?>
        <a class="author-chip" href="<?= author_url((int) $article['author_id']) ?>">
          <span class="avatar"><?= e(initial($article['author'])) ?></span>
          <span><small>بقلم</small><strong><?= e($article['author']) ?></strong></span>
        </a>
      <?php endif; ?>
      <div class="meta-list">
        <span><?= e(ar_date($article['published_at'] ?? $article['created_at'])) ?></span>
        <span><?= reading_time($article['body']) ?> دقائق قراءة</span>
        <span><?= number_format((int) $article['views']) ?> مشاهدة</span>
      </div>
    </div>
  </header>

  <?php if ($article['cover_image']): ?>
    <figure class="article-cover container">
      <img src="<?= e(upload_url('articles/' . $article['cover_image'])) ?>" alt="">
    </figure>
  <?php endif; ?>

  <div class="container narrow">
    <div class="article-body prose"><?= $article['body'] /* تم تنظيفه عند الحفظ */ ?></div>

    <div class="share">
      <span>شارك المقال</span>
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>" target="_blank" rel="noopener">فيسبوك</a>
      <a href="https://twitter.com/intent/tweet?url=<?= $shareUrl ?>&text=<?= $shareText ?>" target="_blank" rel="noopener">X</a>
      <a href="https://wa.me/?text=<?= $shareText ?>%20<?= $shareUrl ?>" target="_blank" rel="noopener">واتساب</a>
      <a href="https://t.me/share/url?url=<?= $shareUrl ?>&text=<?= $shareText ?>" target="_blank" rel="noopener">تيليگرام</a>
      <button type="button" class="copy-link" data-url="<?= e(full_url('article.php?id=' . $id)) ?>">نسخ الرابط</button>
    </div>

    <?php if ($article['author']): ?>
    <aside class="author-box">
      <span class="avatar-lg"><?= e(initial($article['author'])) ?></span>
      <div>
        <span class="kicker">عن الكاتب</span>
        <h3><?= e($article['author']) ?></h3>
        <?php if ($article['author_bio']): ?><p><?= e($article['author_bio']) ?></p><?php endif; ?>
        <a href="<?= author_url((int) $article['author_id']) ?>">كل مقالات الكاتب (<?= $moreByAuthor ?>) ←</a>
      </div>
    </aside>
    <?php endif; ?>
  </div>
</article>

<?php if ($related): ?>
<section class="container section">
  <h2 class="rule-title"><span>اقرأ أيضاً</span></h2>
  <div class="grid-3">
    <?php foreach ($related as $a): ?>
      <article class="story-card">
        <a href="<?= article_url($a) ?>"><?= article_thumb($a, 'thumb ratio-card') ?></a>
        <a class="kicker" href="<?= url('articles.php?cat=' . urlencode($a['category'])) ?>"><?= e($a['category']) ?></a>
        <h3 class="headline-sm"><a href="<?= article_url($a) ?>"><?= e($a['title']) ?></a></h3>
        <?= byline($a, false) ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
