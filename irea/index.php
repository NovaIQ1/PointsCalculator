<?php
require __DIR__ . '/includes/bootstrap.php';

$featured = q("SELECT a.*, u.name AS author FROM articles a LEFT JOIN users u ON u.id = a.author_id
               WHERE a.status = 'published' ORDER BY a.is_featured DESC, a.published_at DESC LIMIT 1")->fetch();
$latest = q("SELECT a.*, u.name AS author FROM articles a LEFT JOIN users u ON u.id = a.author_id
             WHERE a.status = 'published' AND a.id <> ? ORDER BY a.published_at DESC LIMIT 6", [$featured['id'] ?? 0])->fetchAll();
$membersCount = (int) q("SELECT COUNT(*) FROM members WHERE status <> 'rejected'")->fetchColumn();
$articlesCount = (int) q("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn();
$goals = array_filter(array_map('trim', preg_split('/\r?\n/', (string) setting('goals', "نشر ثقافة الطاقة المتجددة وترشيد الاستهلاك في المجتمع العراقي.\nدعم الباحثين والمهندسين والطلبة العاملين في مجال الطاقة النظيفة.\nالمساهمة في صياغة السياسات والتشريعات الداعمة للتحول الطاقوي.\nبناء شراكات مع المؤسسات المحلية والدولية لتنفيذ مشاريع مستدامة."))));

$pageTitle = '';
$active = 'home';
require __DIR__ . '/includes/layout/header.php';
?>
<section class="hero">
  <div class="hero-sun" aria-hidden="true"></div>
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="eyebrow"><?= e(setting('hero_eyebrow', 'منظمة علمية مهنية غير ربحية')) ?></span>
      <h1><?= e(setting('hero_title', 'طاقة نظيفة لعراقٍ أكثر إشراقاً')) ?></h1>
      <p class="lead"><?= e(setting('hero_text', 'نجمع المهندسين والباحثين والمهتمين بالطاقة المتجددة في العراق لنشر المعرفة، ودعم المشاريع، والمساهمة في بناء مستقبل طاقة مستدام.')) ?></p>
      <div class="hero-actions">
        <a class="btn btn-sun btn-lg" href="<?= url('membership.php') ?>">قدّم على العضوية الآن</a>
        <a class="btn btn-ghost-light btn-lg" href="<?= url('articles.php') ?>">تصفّح المقالات</a>
      </div>
    </div>
    <?php if (setting('show_stats', '1') === '1'): ?>
    <div class="hero-panel" aria-label="أرقام الجمعية">
      <div class="meter">
        <span class="meter-label">الأعضاء المسجّلون</span>
        <strong class="meter-value" data-count="<?= $membersCount ?>"><?= number_format($membersCount) ?></strong>
        <span class="meter-bar"><i style="--w: <?= min(100, 18 + $membersCount) ?>%"></i></span>
      </div>
      <div class="meter-row">
        <div class="meter small">
          <span class="meter-label">مقالات منشورة</span>
          <strong class="meter-value"><?= number_format($articlesCount) ?></strong>
        </div>
        <div class="meter small">
          <span class="meter-label">محافظة نغطيها</span>
          <strong class="meter-value">18</strong>
        </div>
      </div>
      <div class="sources">
        <span>☀️ شمسية</span><span>🌬️ رياح</span><span>💧 مائية</span><span>🌱 حيوية</span>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="kicker">من المدوّنة</span>
        <h2>أحدث المقالات والأخبار</h2>
      </div>
      <a class="link-arrow" href="<?= url('articles.php') ?>">كل المقالات ←</a>
    </div>

    <?php if (!$featured): ?>
      <div class="empty-state">
        <p>لا توجد مقالات منشورة بعد.</p>
      </div>
    <?php else: ?>
      <div class="articles-layout">
        <a class="article-featured" href="<?= url('article.php?id=' . $featured['id']) ?>">
          <div class="thumb">
            <?php if ($featured['cover_image']): ?><img src="<?= e(upload_url('articles/' . $featured['cover_image'])) ?>" alt=""><?php else: ?><div class="thumb-fallback"></div><?php endif; ?>
          </div>
          <div class="body">
            <span class="tag"><?= e($featured['category']) ?></span>
            <h3><?= e($featured['title']) ?></h3>
            <p><?= e($featured['excerpt'] ?: str_excerpt($featured['body'], 220)) ?></p>
            <span class="meta"><?= e(ar_date($featured['published_at'])) ?><?= $featured['author'] ? ' · ' . e($featured['author']) : '' ?></span>
          </div>
        </a>
        <div class="article-list">
          <?php foreach (array_slice($latest, 0, 3) as $a): ?>
            <a class="article-row" href="<?= url('article.php?id=' . $a['id']) ?>">
              <div class="thumb">
                <?php if ($a['cover_image']): ?><img src="<?= e(upload_url('articles/' . $a['cover_image'])) ?>" alt="" loading="lazy"><?php else: ?><div class="thumb-fallback"></div><?php endif; ?>
              </div>
              <div>
                <span class="tag"><?= e($a['category']) ?></span>
                <h4><?= e($a['title']) ?></h4>
                <span class="meta"><?= e(ar_date($a['published_at'])) ?></span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if (count($latest) > 3): ?>
        <div class="card-grid">
          <?php foreach (array_slice($latest, 3) as $a): ?>
            <?php include __DIR__ . '/includes/layout/article-card.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<section class="section section-paper" id="about">
  <div class="container about-grid">
    <div>
      <span class="kicker">من نحن</span>
      <h2><?= e(setting('about_title', 'عن الجمعية')) ?></h2>
      <div class="prose">
        <?= nl2p(setting('about_text', 'الجمعية العراقية للطاقة المتجددة منظمة علمية مهنية تُعنى بتطوير قطاع الطاقة المتجددة في العراق، من خلال نشر الوعي، وتنظيم الورش والمؤتمرات، ودعم البحث العلمي، وربط المختصين بالجهات الحكومية والخاصة.')) ?>
      </div>
    </div>
    <div>
      <h3 class="goals-title">أهدافنا</h3>
      <ol class="goals">
        <?php foreach ($goals as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="join-band">
      <div class="join-copy">
        <span class="kicker kicker-light">العضوية</span>
        <h2>انضم إلى مجتمع الطاقة المتجددة في العراق</h2>
        <p>املأ الاستمارة خلال دقائق، وستصدر بطاقة عضويتك الرقمية فوراً باسمك وصورتك.</p>
      </div>
      <ol class="steps">
        <li><b>1</b><span>املأ استمارة العضوية</span></li>
        <li><b>2</b><span>ارفع صورتك الشخصية</span></li>
        <li><b>3</b><span>احصل على بطاقتك مباشرة</span></li>
      </ol>
      <a class="btn btn-sun btn-lg" href="<?= url('membership.php') ?>">احصل على العضوية</a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
