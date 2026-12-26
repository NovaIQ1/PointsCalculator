<?php
require __DIR__ . '/includes/bootstrap.php';

$base = "SELECT a.*, u.name AS author FROM articles a LEFT JOIN users u ON u.id = a.author_id WHERE a.status = 'published'";

$lead = q("$base ORDER BY a.is_featured DESC, a.published_at DESC LIMIT 1")->fetch();
$used = [$lead['id'] ?? 0];
$secondary = q("$base AND a.id NOT IN (" . implode(',', $used) . ") ORDER BY a.published_at DESC LIMIT 2")->fetchAll();
$used = array_merge($used, array_column($secondary, 'id'));
$latest = q("$base AND a.id NOT IN (" . implode(',', array_map('intval', $used)) . ") ORDER BY a.published_at DESC LIMIT 8")->fetchAll();
$mostRead = q("$base ORDER BY a.views DESC, a.published_at DESC LIMIT 5")->fetchAll();

$sections = [];
foreach (article_categories() as $cat) {
    $rows = q("$base AND a.category = ? ORDER BY a.published_at DESC LIMIT 4", [$cat])->fetchAll();
    if (count($rows) >= 2) {
        $sections[$cat] = $rows;
    }
    if (count($sections) >= 3) {
        break;
    }
}

$writers = q("SELECT u.id, u.name, u.bio, COUNT(a.id) AS n FROM users u JOIN articles a ON a.author_id = u.id AND a.status = 'published'
              GROUP BY u.id, u.name, u.bio ORDER BY n DESC LIMIT 4")->fetchAll();

$pageTitle = '';
$active = 'home';
require __DIR__ . '/includes/layout/header.php';
?>
<?php if (!$lead): ?>
  <section class="container section">
    <div class="empty-state">
      <h2>لا توجد مقالات منشورة بعد</h2>
      <p>ابدأ بكتابة أول مقال من لوحة التحكم.</p>
      <a class="btn btn-accent" href="<?= url('admin/article-edit.php') ?>">اكتب مقالاً</a>
    </div>
  </section>
<?php else: ?>

<section class="container front">
  <article class="lead-story">
    <a href="<?= article_url($lead) ?>" class="lead-media"><?= article_thumb($lead, 'thumb ratio-wide', false) ?></a>
    <div class="lead-text">
      <a class="kicker" href="<?= url('articles.php?cat=' . urlencode($lead['category'])) ?>"><?= e($lead['category']) ?></a>
      <h1 class="headline"><a href="<?= article_url($lead) ?>"><?= e($lead['title']) ?></a></h1>
      <p class="dek"><?= e($lead['excerpt'] ?: str_excerpt($lead['body'], 220)) ?></p>
      <?= byline($lead) ?>
    </div>
  </article>

  <div class="front-secondary">
    <?php foreach ($secondary as $a): ?>
      <article class="story-stack">
        <a href="<?= article_url($a) ?>"><?= article_thumb($a, 'thumb ratio-card') ?></a>
        <a class="kicker" href="<?= url('articles.php?cat=' . urlencode($a['category'])) ?>"><?= e($a['category']) ?></a>
        <h2 class="headline-sm"><a href="<?= article_url($a) ?>"><?= e($a['title']) ?></a></h2>
        <?= byline($a, false) ?>
      </article>
    <?php endforeach; ?>
  </div>

  <aside class="most-read">
    <h2 class="rule-title"><span>الأكثر قراءة</span></h2>
    <ol>
      <?php foreach ($mostRead as $a): ?>
        <li>
          <a href="<?= article_url($a) ?>"><?= e($a['title']) ?></a>
          <span class="meta"><?= e($a['author'] ?? '') ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </aside>
</section>

<?php if ($latest): ?>
<section class="container section">
  <h2 class="rule-title"><span>أحدث المقالات</span><a href="<?= url('articles.php') ?>">المزيد ←</a></h2>
  <div class="grid-4">
    <?php foreach ($latest as $a): ?>
      <article class="story-card">
        <a href="<?= article_url($a) ?>"><?= article_thumb($a, 'thumb ratio-card') ?></a>
        <a class="kicker" href="<?= url('articles.php?cat=' . urlencode($a['category'])) ?>"><?= e($a['category']) ?></a>
        <h3 class="headline-sm"><a href="<?= article_url($a) ?>"><?= e($a['title']) ?></a></h3>
        <p class="summary"><?= e($a['excerpt'] ?: str_excerpt($a['body'], 110)) ?></p>
        <?= byline($a, false) ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="join-strip">
  <div class="container join-inner">
    <div class="join-quote" aria-hidden="true">”</div>
    <div class="join-copy">
      <h2>كن جزءاً من مجتمع <?= e(site_name()) ?></h2>
      <p>سجّل عضويتك خلال دقائق، واحصل فوراً على بطاقة عضوية رقمية باسمك وصورتك.</p>
    </div>
    <a class="btn btn-light-solid btn-lg" href="<?= url('membership.php') ?>">احصل على العضوية</a>
  </div>
</section>

<?php foreach ($sections as $cat => $rows): $first = array_shift($rows); ?>
<section class="container section section-cat">
  <h2 class="rule-title"><span><?= e($cat) ?></span><a href="<?= url('articles.php?cat=' . urlencode($cat)) ?>">كل مقالات القسم ←</a></h2>
  <div class="cat-layout">
    <article class="cat-main">
      <a href="<?= article_url($first) ?>"><?= article_thumb($first, 'thumb ratio-wide') ?></a>
      <div>
        <h3 class="headline-md"><a href="<?= article_url($first) ?>"><?= e($first['title']) ?></a></h3>
        <p class="summary"><?= e($first['excerpt'] ?: str_excerpt($first['body'], 180)) ?></p>
        <?= byline($first) ?>
      </div>
    </article>
    <div class="cat-list">
      <?php foreach ($rows as $a): ?>
        <article class="story-row">
          <div>
            <h3 class="headline-xs"><a href="<?= article_url($a) ?>"><?= e($a['title']) ?></a></h3>
            <?= byline($a, false) ?>
          </div>
          <a href="<?= article_url($a) ?>"><?= article_thumb($a, 'thumb ratio-square') ?></a>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endforeach; ?>

<?php if ($writers): ?>
<section class="section writers-band">
  <div class="container">
    <h2 class="rule-title"><span>كتّابنا</span></h2>
    <div class="writers">
      <?php foreach ($writers as $w): ?>
        <a class="writer" href="<?= author_url((int) $w['id']) ?>">
          <span class="avatar-lg"><?= e(initial($w['name'])) ?></span>
          <strong><?= e($w['name']) ?></strong>
          <?php if ($w['bio']): ?><small><?= e(str_excerpt($w['bio'], 70)) ?></small><?php endif; ?>
          <span class="count"><?= (int) $w['n'] ?> مقال</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php endif; ?>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
