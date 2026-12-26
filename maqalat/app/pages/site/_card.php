<?php /** بطاقة مقال عمودية — يتوقع $p */ ?>
<article class="post-card">
  <a href="<?= e(post_url($p)) ?>" tabindex="-1" aria-hidden="true"><?= post_cover($p, 'ratio-wide') ?></a>
  <div class="post-card-body">
    <?= category_pill($p) ?>
    <h3><a href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a></h3>
    <p><?= e($p['excerpt'] ?: str_excerpt($p['body'], 120)) ?></p>
    <?= post_meta($p) ?>
  </div>
</article>
