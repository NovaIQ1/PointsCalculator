<?php
/** صفحة نجاح طلب العضوية مع البطاقة */
require_once APP_ROOT . '/app/lib/card.php';

$m = q_row('SELECT * FROM members WHERE token = ?', [$params['token']]);
if (!$m) {
    abort(404, 'لم يُعثر على هذا الطلب.');
}
$cardUrl = url('card/' . $m['token']);

site_header(['title' => 'تم استلام طلبك', 'active' => 'join', 'noindex' => true]);
?>
<section class="wrap done">
  <div class="done-head">
    <span class="done-icon"><?= icon('check') ?></span>
    <h1>شكراً <?= e(explode(' ', trim($m['full_name']))[0]) ?>، وصلنا طلبك</h1>
    <p>رقم عضويتك <b dir="ltr"><?= e($m['membership_no']) ?></b>. هذه بطاقتك، نزّلها واحتفظ بها.
      <?= $m['status'] === 'pending' ? 'ستُراجع الإدارة طلبك قريباً.' : '' ?></p>
  </div>

  <?php if ($m['card_file'] && is_file(STORAGE . '/cards/' . $m['card_file'])): ?>
    <figure class="done-card"><img src="<?= e($cardUrl) ?>" alt="بطاقة العضوية — <?= e($m['full_name']) ?>"></figure>
    <div class="done-actions">
      <a class="btn btn-accent btn-lg" href="<?= e(url('card/' . $m['token'], ['dl' => 1])) ?>"><?= icon('download') ?> تنزيل البطاقة</a>
      <a class="btn btn-ghost btn-lg" href="<?= e(url()) ?>">العودة للرئيسية</a>
    </div>
  <?php else: ?>
    <div class="alert alert-warning">سجّلنا طلبك، لكن تعذّر إنشاء صورة البطاقة الآن. ستصلك البطاقة بعد مراجعة الإدارة.</div>
  <?php endif; ?>

  <div class="done-tips">
    <div><?= icon('shield') ?><p><b>رمز التحقق: <span dir="ltr"><?= e(member_verify_code($m)) ?></span></b>يمكن لأي جهة التأكد من صحة بطاقتك من صفحة «التحقق من بطاقة».</p></div>
    <div><?= icon('download') ?><p><b>احفظ هذه الصفحة</b>رابطها خاص بك، يمكنك العودة إليه لتنزيل البطاقة مجدداً.</p></div>
  </div>
</section>
<?php site_footer();
