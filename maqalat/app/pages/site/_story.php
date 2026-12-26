<?php /** عنصر مقال أفقي في القوائم — يتوقع $p */ ?>
<article class="story">
  <a class="story-thumb" href="<?= e(post_url($p)) ?>" tabindex="-1" aria-hidden="true"><?= post_cover($p, 'ratio-wide') ?></a>
  <div class="story-body">
    <?= category_pill($p) ?>
    <h3 class="story-title"><a href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a></h3>
    <p class="story-dek"><?= e($p['excerpt'] ?: str_excerpt($p['body'], 150)) ?></p>
    <?= post_meta($p) ?>
  </div>
</article>
