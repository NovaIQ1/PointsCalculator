<?php
/** عن المؤسسة + معرض الشهادات والموافقات */
$page = get_page('about');
$docs = foundation_documents();
$facts = [];
foreach (preg_split('/\R/u', opt('about_facts')) as $line) {
    if (str_contains($line, '|')) {
        [$k, $v] = array_map('trim', explode('|', $line, 2));
        if ($k !== '' && $v !== '') {
            $facts[] = [$k, $v];
        }
    }
}
site_header(['title' => $page['title'], 'active' => 'about', 'canonical' => url('about'),
    'description' => str_excerpt($page['body'], 160)]);
page_hero($page['title'], $page['lead']);
$current = 'about';
ob_start();
if ($facts): ?>
  <div class="aside-box facts-box">
    <h2 class="aside-title"><?= icon('award') ?> المؤسسة في سطور</h2>
    <dl><?php foreach ($facts as [$k, $v]): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?></dl>
  </div>
<?php endif;
$asideTop = ob_get_clean(); ?>
<div class="wrap doc-layout">
  <article class="doc-main">
    <div class="doc-prose doc-about"><?= $page['body'] ?></div>
    <?php if ($page['image']): $src = media_url($page['image']); ?>
    <figure class="letter"><a class="letter-img" href="<?= e($src) ?>" target="_blank" rel="noopener" data-lightbox><img src="<?= e($src) ?>" alt="" loading="lazy"></a>
      <?php if (!empty($page['image_caption'])): ?><figcaption><?= nl2br(e($page['image_caption'])) ?></figcaption><?php endif; ?></figure>
    <?php endif; ?>
  </article>
  <?php require __DIR__ . '/_aside.php'; ?>
</div>

<?php if ($docs): ?>
<section class="docs-section" id="documents" aria-labelledby="docs-title">
  <div class="wrap">
    <div class="section-head">
      <h2 class="section-title" id="docs-title"><span class="title-mark" aria-hidden="true"></span>الشهادات والموافقات الرسمية</h2>
    </div>
    <div class="docs-grid">
      <?php foreach ($docs as $d): $src = media_url($d['file']); ?>
        <figure class="doc-card">
          <a href="<?= e($src) ?>" target="_blank" rel="noopener" data-lightbox data-caption="<?= e($d['title'] . ($d['caption'] ? ' — ' . $d['caption'] : '')) ?>">
            <img src="<?= e($src) ?>" alt="<?= e($d['title']) ?>" loading="lazy">
          </a>
          <figcaption><b><?= e($d['title']) ?></b><?php if ($d['caption']): ?><small><?= e($d['caption']) ?></small><?php endif; ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php join_invite('invite-page'); site_footer();
