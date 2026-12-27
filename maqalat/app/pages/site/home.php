<?php
/** الصفحة الرئيسية: دعوة التسجيل، المقالات المختارة (المثبّتة)، أحدث المقالات، تعريف بالمؤسسة */

$notIn = static fn(array $ids): string => 'p.id NOT IN (' . implode(',', array_map('intval', $ids ?: [0])) . ')';

// المقالات المختارة الثابتة في الواجهة (يحددها المدير بخيار «تثبيت في الرئيسية»)
// المقال المثبّت الأول يظهر كبيراً، وتكتمل القائمة بجانبه بأحدث المقالات حتى 4 عناوين
$pinned = public_posts('p.is_featured = 1', [], 7, 0, 'p.feature_order ASC, p.published_at DESC');
if (count($pinned) < 5) {
    $ids = array_map(fn($p) => (int) $p['id'], $pinned);
    $pinned = array_merge($pinned, public_posts($notIn($ids), [], 5 - count($pinned)));
}
$lead = array_shift($pinned);
$shown = array_map(fn($p) => (int) $p['id'], array_filter([$lead, ...$pinned]));
$latest = public_posts($notIn($shown), [], 6);
$totalPosts = count_public_posts();

$about = get_page('about');
preg_match('#<p>(.*?)</p>#su', $about['body'], $m);
$aboutIntro = trim(html_entity_decode(strip_tags($m[1] ?? ''), ENT_QUOTES, 'UTF-8'));

site_header(['active' => 'home', 'canonical' => url(), 'description' => opt('site_description'),
    'jsonld' => ['@context' => 'https://schema.org', '@type' => 'NGO', 'name' => site_name(), 'alternateName' => opt('site_name_en') ?: null,
        'url' => full_url(url()), 'logo' => full_url(base_path() . '/assets/img/logo-256.png'), 'email' => opt('contact_email') ?: null,
        'telephone' => opt('contact_phone') ?: null, 'address' => opt('contact_address') ?: null, 'foundingDate' => '1992']]);

join_invite('invite-home');
?>

<?php if ($lead): ?>
<section class="wrap home-picks" aria-labelledby="picks-title">
  <div class="section-head">
    <h2 class="section-title" id="picks-title"><span class="title-mark" aria-hidden="true"></span>مقالات مختارة</h2>
    <a class="more-link" href="<?= e(url('articles')) ?>">كل المقالات <?= icon('arrow', 'icon-sm') ?></a>
  </div>
  <div class="picks-grid<?= $pinned ? '' : ' is-single' ?>">
    <article class="pick-lead">
      <a class="pick-lead-cover" href="<?= e(post_url($lead)) ?>" tabindex="-1" aria-hidden="true"><?= post_cover($lead, 'ratio-wide', false) ?></a>
      <div class="pick-lead-body">
        <?= category_pill($lead) ?>
        <h3><a href="<?= e(post_url($lead)) ?>"><?= e($lead['title']) ?></a></h3>
        <p><?= e($lead['excerpt'] ?: str_excerpt($lead['body'], 220)) ?></p>
        <?= post_meta($lead) ?>
      </div>
    </article>
    <?php if ($pinned): ?>
    <div class="pick-list">
      <?php foreach ($pinned as $p): ?>
        <article class="pick">
          <a class="pick-thumb" href="<?= e(post_url($p)) ?>" tabindex="-1" aria-hidden="true"><?= post_cover($p, 'ratio-wide') ?></a>
          <div>
            <?= category_pill($p) ?>
            <h3><a href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a></h3>
            <?= post_meta($p, false) ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php else: ?>
<section class="wrap home-picks">
  <div class="empty-block">
    <?= icon('pen', 'icon-xl') ?>
    <h2>لا توجد مقالات منشورة بعد</h2>
    <p>ستظهر هنا المقالات المختارة وأخبار المؤسسة فور نشرها من لوحة التحكم.</p>
  </div>
</section>
<?php endif; ?>

<section class="quick-links" aria-label="خدمات العضوية">
  <div class="wrap quick-grid">
    <a class="quick" href="<?= e(url('privileges')) ?>"><span class="quick-icon"><?= icon('star') ?></span><b>امتيازات العضوية</b><small>الحقوق التي يكفلها قانون حقوق الصحفيين لأعضاء المؤسسة</small></a>
    <a class="quick" href="<?= e(url('conditions')) ?>"><span class="quick-icon"><?= icon('scale') ?></span><b>شروط الانتماء</b><small>شروط الانضمام والمستمسكات المطلوبة</small></a>
    <a class="quick" href="<?= e(url('join')) ?>"><span class="quick-icon"><?= icon('id') ?></span><b>استمارة الانتماء والتجديد</b><small>قدّم طلب الانتماء أو جدّد هويتك</small></a>
    <?php if (opt('verify_enabled') === '1'): ?>
    <a class="quick" href="<?= e(url('verify')) ?>"><span class="quick-icon"><?= icon('shield') ?></span><b>التحقق من هوية عضو</b><small>تأكد من صحة هوية المؤسسة ونفاذها</small></a>
    <?php endif; ?>
  </div>
</section>

<?php if ($latest): ?>
<section class="wrap home-latest" aria-labelledby="latest-title">
  <div class="section-head">
    <h2 class="section-title" id="latest-title"><span class="title-mark" aria-hidden="true"></span>أحدث المقالات</h2>
    <a class="more-link" href="<?= e(url('articles')) ?>">كل المقالات (<?= ar_num($totalPosts) ?>) <?= icon('arrow', 'icon-sm') ?></a>
  </div>
  <div class="card-grid">
    <?php foreach ($latest as $p): require __DIR__ . '/_card.php'; endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="about-band" aria-labelledby="about-band-title">
  <div class="wrap about-band-inner">
    <img src="<?= e(asset('img/logo-256.png')) ?>" alt="" width="180" height="180" loading="lazy">
    <div>
      <span class="eyebrow">عن المؤسسة</span>
      <h2 id="about-band-title"><?= e(site_name()) ?></h2>
      <?php if ($aboutIntro): ?><p><?= e(str_excerpt($aboutIntro, 420)) ?></p><?php endif; ?>
      <div class="about-band-actions">
        <a class="btn btn-light" href="<?= e(url('about')) ?>">المزيد عن المؤسسة <?= icon('arrow', 'icon-sm') ?></a>
        <a class="btn btn-ghost-light" href="<?= e(url('contact')) ?>">اتصل بنا</a>
      </div>
    </div>
  </div>
</section>

<?php site_footer();
