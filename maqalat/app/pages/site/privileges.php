<?php
/** امتيازات العضوية: النقاط كنص + صورة كتاب موافقة مكتب رئيس الوزراء مع وصفها */
$page = get_page('privileges');
site_header(['title' => $page['title'], 'active' => 'privileges', 'canonical' => url('privileges'),
    'description' => $page['lead'] ?: str_excerpt($page['body'], 160)]);
page_hero($page['title'], $page['lead']);
$current = 'privileges';
?>
<div class="wrap doc-layout">
  <article class="doc-main">
    <div class="doc-prose"><?= $page['body'] ?></div>
    <?php if ($page['image']): $src = media_url($page['image']); ?>
    <figure class="letter">
      <a class="letter-img" href="<?= e($src) ?>" target="_blank" rel="noopener" data-lightbox aria-label="عرض الصورة بالحجم الكامل">
        <img src="<?= e($src) ?>" alt="<?= e(str_excerpt((string) $page['image_caption'], 120) ?: 'صورة الكتاب') ?>" loading="lazy">
        <span class="zoom-hint"><?= icon('zoom', 'icon-sm') ?> تكبير</span>
      </a>
      <?php if (!empty($page['image_caption'])): ?><figcaption><?= nl2br(e($page['image_caption'])) ?></figcaption><?php endif; ?>
    </figure>
    <?php endif; ?>
  </article>
  <?php require __DIR__ . '/_aside.php'; ?>
</div>
<?php join_invite('invite-page'); site_footer();
