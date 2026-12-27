<?php
/** صفحة ما بعد إرسال الاستمارة — رابطها خاص بالمتقدم ويُظهر حالة طلبه */
require_once APP_ROOT . '/app/lib/card.php';

$m = q_row('SELECT * FROM members WHERE token = ?', [$params['token']]);
if (!$m) {
    abort(404, 'لم يُعثر على هذا الطلب.');
}
$data = json_decode((string) $m['data'], true) ?: [];
$cardVisible = member_card_public($m);
$first = explode(' ', trim($m['full_name']))[0];
$isRenewal = ($data['membership_type'] ?? '') === RENEWAL_TYPE;

site_header(['title' => 'حالة الطلب', 'active' => 'join', 'noindex' => true]);
?>
<section class="wrap done">
  <div class="done-head">
    <?php if ($m['status'] === 'rejected'): ?>
      <span class="done-icon is-bad"><?= icon('close') ?></span>
      <h1>لم تتم الموافقة على الطلب</h1>
      <p>للاستفسار عن سبب عدم الموافقة يرجى التواصل مع إدارة المؤسسة.</p>
    <?php elseif ($m['status'] === 'approved'): ?>
      <span class="done-icon"><?= icon('check') ?></span>
      <h1>تمت الموافقة على طلبك</h1>
      <p>مبارك <?= e($first) ?>، رقم عضويتك <b dir="ltr"><?= e($m['membership_no']) ?></b><?= $m['expires_at'] ? ' وهي سارية حتى ' . e(ar_date($m['expires_at'])) : '' ?>.</p>
    <?php else: ?>
      <span class="done-icon"><?= icon('check') ?></span>
      <h1>تم الإرسال بنجاح! سيتم مراجعة طلبك.</h1>
      <p>شكراً <?= e($first) ?>، وصل طلب <?= $isRenewal ? 'التجديد' : 'الانتماء' ?> إلى إدارة المؤسسة وسيتم تدقيق البيانات والمستمسكات.
        رقم طلبك <b dir="ltr"><?= e($m['membership_no']) ?></b>.</p>
    <?php endif; ?>
  </div>

  <?php if ($cardVisible && $m['card_file'] && is_file(STORAGE . '/cards/' . $m['card_file'])): ?>
    <figure class="done-card"><img src="<?= e(url('card/' . $m['token'])) ?>" alt="هوية العضوية — <?= e($m['full_name']) ?>"></figure>
    <div class="done-actions">
      <a class="btn btn-accent btn-lg" href="<?= e(url('card/' . $m['token'], ['dl' => 1])) ?>"><?= icon('download') ?> تنزيل الهوية</a>
      <a class="btn btn-ghost btn-lg" href="<?= e(url()) ?>">العودة للرئيسية</a>
    </div>
  <?php else: ?>
    <dl class="done-summary">
      <div><dt>الاسم</dt><dd><?= e($m['full_name']) ?></dd></div>
      <div><dt>نوع العضوية</dt><dd><?= e($data['membership_type'] ?? '—') ?></dd></div>
      <div><dt>رقم الطلب</dt><dd dir="ltr"><?= e($m['membership_no']) ?></dd></div>
      <div><dt>تاريخ الإرسال</dt><dd><?= e(ar_date($m['created_at'], true)) ?></dd></div>
      <div><dt>حالة الطلب</dt><dd><?= e(member_status_label($m['status'])) ?></dd></div>
    </dl>
    <div class="done-actions">
      <a class="btn btn-primary btn-lg" href="<?= e(url()) ?>">العودة للرئيسية</a>
      <a class="btn btn-ghost btn-lg" href="<?= e(url('contact')) ?>">اتصل بنا</a>
    </div>
  <?php endif; ?>

  <div class="done-tips">
    <div><?= icon('link') ?><p><b>احفظ رابط هذه الصفحة</b>رابطها خاص بك، ارجع إليه لمتابعة حالة طلبك<?= opt('show_card_to_applicant') === '1' ? '' : ' وتنزيل الهوية بعد الموافقة' ?>.</p></div>
    <div><?= icon('phone') ?><p><b>للاستفسار</b>تواصل مع إدارة المؤسسة<?= ($p = opt('contact_phone')) ? ' على الرقم <span dir="ltr">' . e($p) . '</span>' : '' ?> مع ذكر رقم الطلب.</p></div>
  </div>
</section>
<?php site_footer();
