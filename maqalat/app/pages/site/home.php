<?php
/** الصفحة الرئيسية */

$hero = public_posts('p.is_featured = 1', [], 1)[0] ?? public_posts('', [], 1)[0] ?? null;
$shown = $hero ? [(int) $hero['id']] : [0];
$notIn = static fn(array $ids): string => 'p.id NOT IN (' . implode(',', array_map('intval', $ids)) . ')';

$picks = public_posts($notIn($shown), [], 3);
foreach ($picks as $p) {
    $shown[] = (int) $p['id'];
}
$latest = public_posts($notIn($shown), [], 6);
foreach ($latest as $p) {
    $shown[] = (int) $p['id'];
}
$popular = public_posts('', [], 5, 0, 'p.views DESC, p.published_at DESC');
$writers = q_all('SELECT u.id, u.name, u.username, u.avatar, u.bio, COUNT(p.id) AS posts_count
                  FROM users u JOIN posts p ON p.author_id = u.id AND ' . POST_PUBLIC . '
                  WHERE u.is_active = 1 GROUP BY u.id ORDER BY posts_count DESC, u.name LIMIT 6');

// أقسام مميزة: أكثر قسمين فيهما مقالات لم تظهر بعد
$spotlights = [];
foreach (categories() as $c) {
    if (count($spotlights) >= 2 || $c['posts_count'] < 3) {
        continue;
    }
    $items = public_posts('p.category_id = ?', [$c['id']], 3);
    if (count($items) >= 3) {
        $spotlights[] = ['cat' => $c, 'posts' => $items];
    }
}
$totalPosts = count_public_posts();

site_header(['active' => 'home', 'canonical' => url(), 'description' => setting('site_description', site_tagline())]);
?>

<?php if (!$hero): ?>
<section class="wrap empty-home">
  <div class="empty-card">
    <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="64" height="64">
    <h1>أهلاً بك في <?= e(site_name()) ?></h1>
    <p>لا توجد مقالات منشورة بعد. ادخل إلى لوحة التحكم واكتب أول مقال، أو أضف كتّاباً ليكتبوا معك.</p>
    <div class="error-actions">
      <a class="btn btn-primary" href="<?= e(admin_url('post-edit')) ?>"><?= icon('pen') ?> اكتب أول مقال</a>
      <a class="btn btn-ghost" href="<?= e(url('join')) ?>">استمارة العضوية</a>
    </div>
  </div>
</section>
<?php else: ?>

<section class="wrap hero">
  <article class="hero-main">
    <a class="hero-link" href="<?= e(post_url($hero)) ?>" aria-label="<?= e($hero['title']) ?>"></a>
    <?= post_cover($hero, 'hero-cover', false) ?>
    <div class="hero-body">
      <?= category_pill($hero) ?>
      <h1 class="hero-title"><a href="<?= e(post_url($hero)) ?>"><?= e($hero['title']) ?></a></h1>
      <p class="hero-dek"><?= e($hero['excerpt'] ?: str_excerpt($hero['body'], 170)) ?></p>
      <div class="hero-byline">
        <?= avatar_html($hero['author_name'], $hero['author_avatar'], 'avatar-sm') ?>
        <?= post_meta($hero) ?>
      </div>
    </div>
  </article>

  <?php if ($picks): ?>
  <aside class="hero-side" aria-labelledby="picks-title">
    <h2 class="label-title" id="picks-title">مختارات</h2>
    <?php foreach ($picks as $p): ?>
      <article class="pick">
        <a href="<?= e(post_url($p)) ?>" class="pick-thumb" tabindex="-1" aria-hidden="true"><?= post_cover($p, 'ratio-sq') ?></a>
        <div>
          <?= category_pill($p) ?>
          <h3><a href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a></h3>
          <?= post_meta($p) ?>
        </div>
      </article>
    <?php endforeach; ?>
  </aside>
  <?php endif; ?>
</section>

<?php if (categories()): ?>
<section class="wrap topics" aria-labelledby="topics-title">
  <h2 class="label-title" id="topics-title">تصفّح حسب القسم</h2>
  <div class="topic-cards">
    <?php foreach (categories() as $c): ?>
      <a class="topic-card" href="<?= e(category_url($c['slug'])) ?>" style="--c:<?= e($c['color']) ?>">
        <b><?= e($c['name']) ?></b>
        <small><?= e(ar_count((int) $c['posts_count'], W_POSTS)) ?></small>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<div class="wrap home-grid">
  <section aria-labelledby="latest-title">
    <div class="section-head">
      <h2 class="section-title" id="latest-title">أحدث المقالات</h2>
      <a class="more-link" href="<?= e(url('articles')) ?>">كل المقالات (<?= ar_num($totalPosts) ?>) <?= icon('arrow', 'icon-sm') ?></a>
    </div>
    <?php if ($latest): ?>
      <div class="story-list">
        <?php foreach ($latest as $p): require __DIR__ . '/_story.php'; endforeach; ?>
      </div>
    <?php else: ?>
      <p class="muted">ستظهر هنا المقالات الجديدة.</p>
    <?php endif; ?>
  </section>

  <aside class="sidebar">
    <?php if ($popular): ?>
    <section class="side-box" aria-labelledby="popular-title">
      <h2 class="label-title" id="popular-title">الأكثر قراءة</h2>
      <ol class="ranked">
        <?php foreach ($popular as $i => $p): ?>
          <li><span class="rank"><?= $i + 1 ?></span><div><a href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a><small><?= e($p['author_name'] ?? '') ?></small></div></li>
        <?php endforeach; ?>
      </ol>
    </section>
    <?php endif; ?>

    <?php require __DIR__ . '/_join-box.php'; ?>

    <?php if ($writers): ?>
    <section class="side-box" aria-labelledby="writers-title">
      <h2 class="label-title" id="writers-title">كتّاب المنصة</h2>
      <ul class="writer-list">
        <?php foreach ($writers as $w): ?>
          <li><a href="<?= e(author_url($w['username'])) ?>"><?= avatar_html($w['name'], $w['avatar'], 'avatar-md') ?><span><b><?= e($w['name']) ?></b><small><?= e(ar_count((int) $w['posts_count'], W_POSTS)) ?></small></span></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
  </aside>
</div>

<?php foreach ($spotlights as $s): $c = $s['cat']; ?>
<section class="spotlight" style="--c:<?= e($c['color']) ?>" aria-labelledby="sp-<?= (int) $c['id'] ?>">
  <div class="wrap">
    <div class="section-head">
      <h2 class="section-title" id="sp-<?= (int) $c['id'] ?>"><span class="cat-dot"></span><?= e($c['name']) ?></h2>
      <a class="more-link" href="<?= e(category_url($c['slug'])) ?>">المزيد من <?= e($c['name']) ?> <?= icon('arrow', 'icon-sm') ?></a>
    </div>
    <?php if ($c['description']): ?><p class="section-dek"><?= e($c['description']) ?></p><?php endif; ?>
    <div class="card-grid">
      <?php foreach ($s['posts'] as $p): require __DIR__ . '/_card.php'; endforeach; ?>
    </div>
  </div>
</section>
<?php endforeach; ?>

<?php endif; ?>

<section class="wrap"><div class="cta-band">
  <div>
    <h2>كن جزءاً من مجتمع <?= e(site_name()) ?></h2>
    <p>املأ استمارة العضوية خلال دقائق، واحصل فوراً على بطاقة عضوية رقمية تحمل اسمك وصورتك.</p>
  </div>
  <a class="btn btn-accent btn-lg" href="<?= e(url('join')) ?>"><?= icon('card') ?> احصل على العضوية</a>
</div></section>

<?php site_footer();
