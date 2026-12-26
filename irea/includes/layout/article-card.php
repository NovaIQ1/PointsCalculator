<?php /** @var array $a */ ?>
<a class="article-card" href="<?= url('article.php?id=' . $a['id']) ?>">
  <div class="thumb">
    <?php if ($a['cover_image']): ?><img src="<?= e(upload_url('articles/' . $a['cover_image'])) ?>" alt="" loading="lazy"><?php else: ?><div class="thumb-fallback"></div><?php endif; ?>
  </div>
  <div class="body">
    <span class="tag"><?= e($a['category']) ?></span>
    <h3><?= e($a['title']) ?></h3>
    <p><?= e($a['excerpt'] ?: str_excerpt($a['body'], 140)) ?></p>
    <span class="meta"><?= e(ar_date($a['published_at'])) ?></span>
  </div>
</a>
