<?php
/** صفحة المقال */

$post = q_row(post_select() . ' WHERE p.slug = ?', [$params['slug']]);
if (!$post) {
    abort(404, 'هذا المقال غير موجود أو حُذف.');
}
$isPublic = $post['status'] === 'published' && strtotime((string) $post['published_at']) <= time();
$preview = false;
if (!$isPublic) {
    $u = current_user();
    if (!$u || !(can('posts.all') || (int) $post['author_id'] === (int) $u['id'])) {
        abort(404, 'هذا المقال غير موجود أو حُذف.');
    }
    $preview = true;
}

// عدّاد المشاهدات (مرة لكل زائر في الجلسة)
if ($isPublic && empty($_SESSION['viewed'][$post['id']])) {
    q('UPDATE posts SET views = views + 1 WHERE id = ?', [$post['id']]);
    $_SESSION['viewed'][$post['id']] = 1;
    $post['views']++;
}

[$body, $toc] = build_toc($post['body']);
$url = post_url($post);
$full = full_url($url);

$related = $post['category_id']
    ? public_posts('p.category_id = ? AND p.id <> ?', [$post['category_id'], $post['id']], 3)
    : [];
if (count($related) < 3) {
    $ids = array_merge([(int) $post['id']], array_map(fn($r) => (int) $r['id'], $related));
    $related = array_merge($related, public_posts('p.id NOT IN (' . implode(',', $ids) . ')', [], 3 - count($related)));
}
$prev = $isPublic ? (public_posts('(p.published_at < ? OR (p.published_at = ? AND p.id < ?))', [$post['published_at'], $post['published_at'], $post['id']], 1)[0] ?? null) : null;
$next = $isPublic ? (public_posts('(p.published_at > ? OR (p.published_at = ? AND p.id > ?))', [$post['published_at'], $post['published_at'], $post['id']], 1, 0, 'p.published_at ASC, p.id ASC')[0] ?? null) : null;
$authorPosts = $post['author_id'] ? count_public_posts('p.author_id = ?', [$post['author_id']]) : 0;

$share = [
    'facebook' => ['فيسبوك', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($full)],
    'x'        => ['X', 'https://twitter.com/intent/tweet?url=' . rawurlencode($full) . '&text=' . rawurlencode($post['title'])],
    'whatsapp' => ['واتساب', 'https://wa.me/?text=' . rawurlencode($post['title'] . ' ' . $full)],
    'telegram' => ['تيليگرام', 'https://t.me/share/url?url=' . rawurlencode($full) . '&text=' . rawurlencode($post['title'])],
];

site_header([
    'title'       => $post['title'],
    'description' => $post['excerpt'] ?: str_excerpt($post['body'], 160),
    'image'       => $post['cover'] ? upload_url($post['cover']) : null,
    'type'        => 'article',
    'canonical'   => $url,
    'active'      => 'articles',
    'noindex'     => $preview,
    'body_class'  => 'is-article',
    'jsonld'      => [
        '@context'      => 'https://schema.org',
        '@type'         => 'Article',
        'headline'      => $post['title'],
        'description'   => $post['excerpt'] ?: str_excerpt($post['body'], 160),
        'datePublished' => date('c', strtotime((string) ($post['published_at'] ?? $post['created_at']))),
        'dateModified'  => date('c', strtotime((string) $post['updated_at'])),
        'author'        => ['@type' => 'Person', 'name' => $post['author_name'] ?? site_name()],
        'publisher'     => ['@type' => 'Organization', 'name' => site_name()],
        'image'         => $post['cover'] ? full_url(upload_url($post['cover'])) : null,
        'mainEntityOfPage' => $full,
    ],
]);
?>

<?php if ($preview): ?>
<div class="wrap"><div class="alert alert-warning">معاينة: هذا المقال (<?= e(post_status($post)[0]) ?>) لا يظهر للزوار بعد. <a href="<?= e(admin_url('post-edit', ['id' => $post['id']])) ?>">العودة للتحرير</a></div></div>
<?php endif; ?>

<article class="article">
  <header class="wrap article-head">
    <nav class="crumbs" aria-label="مسار التنقل">
      <a href="<?= e(url()) ?>">الرئيسية</a><span>/</span>
      <?php if ($post['cat_name']): ?><a href="<?= e(category_url($post['cat_slug'])) ?>"><?= e($post['cat_name']) ?></a><?php else: ?><a href="<?= e(url('articles')) ?>">المقالات</a><?php endif; ?>
    </nav>
    <?= category_pill($post) ?>
    <h1 class="article-title"><?= e($post['title']) ?></h1>
    <?php if ($post['excerpt']): ?><p class="article-dek"><?= e($post['excerpt']) ?></p><?php endif; ?>
    <div class="article-byline">
      <?php if ($post['author_name']): ?>
        <a class="byline-author" href="<?= e(author_url($post['author_username'])) ?>">
          <?= avatar_html($post['author_name'], $post['author_avatar'], 'avatar-md') ?>
          <span><b><?= e($post['author_name']) ?></b><small><?= e(ar_count($authorPosts, W_POSTS)) ?></small></span>
        </a>
      <?php endif; ?>
      <ul class="byline-facts">
        <li><?= icon('calendar') ?><time datetime="<?= e(date('c', strtotime((string) ($post['published_at'] ?? $post['created_at'])))) ?>"><?= e(ar_date($post['published_at'] ?? $post['created_at'])) ?></time></li>
        <li><?= icon('clock') ?>قراءة في <?= e(ar_count((int) $post['reading_minutes'], W_MINUTES)) ?></li>
        <li><?= icon('eye') ?><?= ar_num((int) $post['views']) ?> قراءة</li>
      </ul>
    </div>
  </header>

  <?php if ($post['cover']): ?>
  <figure class="wrap article-cover"><img src="<?= e(upload_url($post['cover'])) ?>" alt="<?= e($post['title']) ?>"></figure>
  <?php endif; ?>

  <div class="wrap article-layout <?= $toc ? 'has-toc' : '' ?>">
    <aside class="article-aside">
      <?php if (count($toc) >= 2): ?>
      <details class="toc" open>
        <summary><?= icon('list') ?> محتويات المقال</summary>
        <ol>
          <?php foreach ($toc as $t): ?><li class="toc-l<?= $t['level'] ?>"><a href="#<?= e($t['id']) ?>"><?= e($t['text']) ?></a></li><?php endforeach; ?>
        </ol>
      </details>
      <?php endif; ?>
      <div class="share-box">
        <span class="share-label">شارك المقال</span>
        <div class="share-row">
          <?php foreach ($share as $k => [$label, $href]): ?>
            <a class="share-btn share-<?= $k ?>" href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="مشاركة على <?= e($label) ?>"><?= icon($k) ?></a>
          <?php endforeach; ?>
          <button class="share-btn" type="button" data-copy="<?= e($full) ?>" aria-label="نسخ الرابط"><?= icon('link') ?></button>
        </div>
      </div>
    </aside>

    <div class="prose" id="article-body">
      <?= $body ?>
    </div>
  </div>

  <footer class="wrap article-foot">
    <?php if ($post['author_name']): ?>
    <section class="author-card">
      <?= avatar_html($post['author_name'], $post['author_avatar'], 'avatar-lg') ?>
      <div>
        <span class="eyebrow">عن الكاتب</span>
        <h2><a href="<?= e(author_url($post['author_username'])) ?>"><?= e($post['author_name']) ?></a></h2>
        <?php if ($post['author_bio']): ?><p><?= e($post['author_bio']) ?></p><?php endif; ?>
        <a class="more-link" href="<?= e(author_url($post['author_username'])) ?>">كل مقالات الكاتب (<?= $authorPosts ?>) <?= icon('arrow', 'icon-sm') ?></a>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($prev || $next): ?>
    <nav class="post-nav" aria-label="مقالات أخرى">
      <?php if ($next): ?><a class="post-nav-item" href="<?= e(post_url($next)) ?>" rel="next"><small>→ المقال التالي</small><b><?= e($next['title']) ?></b></a><?php else: ?><span></span><?php endif; ?>
      <?php if ($prev): ?><a class="post-nav-item is-prev" href="<?= e(post_url($prev)) ?>" rel="prev"><small>المقال السابق ←</small><b><?= e($prev['title']) ?></b></a><?php endif; ?>
    </nav>
    <?php endif; ?>
  </footer>
</article>

<?php if ($related): ?>
<section class="related">
  <div class="wrap">
    <div class="section-head"><h2 class="section-title">اقرأ أيضاً</h2></div>
    <div class="card-grid">
      <?php foreach ($related as $p): require __DIR__ . '/_card.php'; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php site_footer();
