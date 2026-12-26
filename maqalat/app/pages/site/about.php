<?php
/** صفحة من نحن */
$stats = [
    ['مقال منشور', count_public_posts()],
    ['كاتب', (int) q_value('SELECT COUNT(DISTINCT p.author_id) FROM posts p WHERE ' . POST_PUBLIC)],
    ['قسم', count(categories())],
    ['عضو', (int) q_value("SELECT COUNT(*) FROM members WHERE status = 'approved'")],
];
$values = array_filter(array_map('trim', explode("\n", (string) setting('about_values', "الكلمة الحرّة المسؤولة\nالدقّة واحترام القارئ\nتنوّع الأصوات والآراء\nالكتابة الرصينة بلغة واضحة"))));
site_header(['title' => setting('about_title', 'من نحن'), 'active' => 'about', 'canonical' => url('about')]);
?>
<section class="page-hero">
  <div class="wrap">
    <span class="eyebrow"><?= e(site_name()) ?></span>
    <h1><?= e(setting('about_title', 'من نحن')) ?></h1>
    <p><?= e(site_tagline()) ?></p>
  </div>
</section>
<div class="wrap about">
  <div class="about-main prose">
    <?= nl2p((string) setting('about_text', site_name() . " منصة عربية للمقالات، تجمع كتّاباً من اختصاصات مختلفة حول هدف واحد: كتابة جادّة تحترم عقل القارئ.\n\nننشر مقالات الرأي والتحليل والثقافة والفكر، ونفتح الباب لكل قلم يملك فكرة واضحة ولغة سليمة.\n\nيمكنك الانضمام إلى مجتمع المنصة عبر استمارة العضوية والحصول على بطاقة عضوية رقمية.")) ?>
  </div>
  <aside class="about-side">
    <?php if ($values): ?>
    <section class="side-box">
      <h2 class="label-title">ما نؤمن به</h2>
      <ul class="values"><?php foreach ($values as $v): ?><li><?= icon('check') ?><?= e($v) ?></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
    <?php require __DIR__ . '/_join-box.php'; ?>
  </aside>
</div>
<section class="wrap stats-row" aria-label="أرقام المنصة">
  <?php foreach ($stats as [$label, $n]): ?><div><b><?= ar_num($n) ?></b><span><?= e($label) ?></span></div><?php endforeach; ?>
</section>
<?php site_footer();
