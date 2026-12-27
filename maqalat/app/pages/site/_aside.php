<?php
/** العمود الجانبي لصفحات المؤسسة — يتوقع $current (اسم الصفحة الحالية) وربما $asideTop (HTML إضافي في الأعلى) */
$links = [
    'privileges' => ['امتيازات العضوية', 'star', url('privileges')],
    'conditions' => ['شروط الانتماء', 'scale', url('conditions')],
    'join'       => ['استمارة الانتماء والتجديد', 'id', url('join')],
    'about'      => ['عن المؤسسة', 'building', url('about')],
    'contact'    => ['اتصل بنا', 'phone', url('contact')],
];
?>
<aside class="doc-aside">
  <?= $asideTop ?? '' ?>
  <?php if (opt('membership_open') === '1'): ?>
  <div class="aside-cta">
    <img src="<?= e(asset('img/logo-96.png')) ?>" alt="" width="56" height="56" loading="lazy">
    <h2>عضوية وهوية المؤسسة</h2>
    <p><?= e(opt('home_invite')) ?>؟</p>
    <a class="btn btn-accent btn-block" href="<?= e(url('join')) ?>"><?= icon('id', 'icon-sm') ?> <?= e(opt('home_invite_button')) ?></a>
  </div>
  <?php endif; ?>
  <nav class="aside-box aside-nav" aria-label="صفحات المؤسسة">
    <?php foreach ($links as $key => [$label, $ic, $href]): if ($key === $current) continue; ?>
      <a href="<?= e($href) ?>"><?= icon($ic) ?> <span><?= e($label) ?></span> <?= icon('arrow', 'icon-sm') ?></a>
    <?php endforeach; ?>
  </nav>
</aside>
