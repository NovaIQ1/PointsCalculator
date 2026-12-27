<?php
/** شروط الانتماء */
$page = get_page('conditions');
site_header(['title' => $page['title'], 'active' => 'conditions', 'canonical' => url('conditions'),
    'description' => $page['lead'] ?: str_excerpt($page['body'], 160)]);
page_hero($page['title'], $page['lead']);
$current = 'conditions';
ob_start(); ?>
  <div class="aside-box">
    <h2 class="aside-title"><?= icon('file') ?> المستمسكات المطلوبة في الاستمارة</h2>
    <ul class="doc-list">
      <?php foreach (required_documents() as $d): ?><li><?= icon('check') ?> <?= e($d) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php $asideTop = ob_get_clean(); ?>
<div class="wrap doc-layout">
  <article class="doc-main">
    <div class="doc-prose"><?= $page['body'] ?></div>
    <?php if ($page['image']): $src = media_url($page['image']); ?>
    <figure class="letter"><a class="letter-img" href="<?= e($src) ?>" target="_blank" rel="noopener" data-lightbox><img src="<?= e($src) ?>" alt="" loading="lazy"></a>
      <?php if (!empty($page['image_caption'])): ?><figcaption><?= nl2br(e($page['image_caption'])) ?></figcaption><?php endif; ?></figure>
    <?php endif; ?>
  </article>
  <?php require __DIR__ . '/_aside.php'; ?>
</div>
<?php join_invite('invite-page'); site_footer();
