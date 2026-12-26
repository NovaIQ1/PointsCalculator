<?php
require __DIR__ . '/includes/bootstrap.php';

$goals = array_filter(array_map('trim', preg_split('/\r?\n/', (string) setting('goals', "نشر المعرفة والفكر الرصين بلغة عربية سليمة.\nفتح المجال أمام الأقلام الجديدة لنشر مقالاتها.\nبناء مجتمع من القرّاء والكتّاب يتبادلون الآراء باحترام."))));

$pageTitle = setting('about_title', 'من نحن');
$active = 'about';
require __DIR__ . '/includes/layout/header.php';
?>
<header class="container narrow page-head center-head">
  <span class="kicker">تعرّف علينا</span>
  <h1><?= e($pageTitle) ?></h1>
  <p class="article-dek"><?= e(site_tagline()) ?></p>
</header>
<div class="container narrow">
  <div class="prose article-body">
    <?= nl2p(setting('about_text', site_name() . ' منصة عربية لنشر المقالات والآراء والدراسات في مختلف المجالات، تجمع نخبة من الكتّاب والباحثين، وتسعى إلى تقديم محتوى رصين وموثوق للقارئ العربي.')) ?>
  </div>
  <?php if ($goals): ?>
    <h2 class="rule-title"><span>رسالتنا</span></h2>
    <ol class="goals">
      <?php foreach ($goals as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
    </ol>
  <?php endif; ?>
  <div class="side-join about-join">
    <h3>هل تودّ الانضمام؟</h3>
    <p>املأ استمارة العضوية واحصل على بطاقتك فوراً.</p>
    <a class="btn btn-accent" href="<?= url('membership.php') ?>">احصل على العضوية</a>
  </div>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
