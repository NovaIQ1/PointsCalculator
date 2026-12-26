<?php
require __DIR__ . '/includes/bootstrap.php';

$token = (string) ($_GET['t'] ?? '');
$member = preg_match('/^[a-f0-9]{40}$/', $token) ? q('SELECT * FROM members WHERE token = ?', [$token])->fetch() : null;
if (!$member) {
    redirect('membership.php');
}

$pageTitle = 'تم استلام طلبك';
$active = 'membership';
require __DIR__ . '/includes/layout/header.php';
?>
<section class="section done">
  <div class="container narrow center">
    <div class="done-badge" aria-hidden="true">✓</div>
    <h1>تم استلام طلب عضويتك بنجاح</h1>
    <p class="lead">شكراً <?= e($member['full_name']) ?>، رقم عضويتك هو <strong dir="ltr"><?= e($member['membership_no']) ?></strong></p>

    <?php if ($member['card_file']): ?>
      <figure class="card-result">
        <img src="<?= url('media.php?type=card&t=' . $member['token']) ?>" alt="بطاقة العضوية">
      </figure>
      <div class="hero-actions center">
        <a class="btn btn-accent btn-lg" href="<?= url('media.php?type=card&dl=1&t=' . $member['token']) ?>">تحميل البطاقة</a>
        <a class="btn btn-outline btn-lg" href="<?= url('index.php') ?>">العودة للرئيسية</a>
      </div>
      <p class="muted small">احتفظ برابط هذه الصفحة إذا أردت تحميل البطاقة لاحقاً.</p>
    <?php else: ?>
      <p>سيتم إصدار بطاقتك قريباً.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
