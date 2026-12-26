<?php
/** التحقق من صحة بطاقة عضوية برقمها ورمز التحقق المطبوع عليها */
require_once APP_ROOT . '/app/lib/card.php';

if (setting('verify_enabled', '1') !== '1') {
    abort(404);
}
$no = strtoupper(trim(mb_substr((string) ($_GET['no'] ?? ''), 0, 40)));
$code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_GET['code'] ?? '')));
$result = null;
$error = '';

if ($no !== '' || $code !== '') {
    if ($no === '' || strlen($code) !== 8) {
        $error = 'أدخل رقم العضوية ورمز التحقق المكوّن من 8 خانات كما يظهران على البطاقة.';
    } elseif (throttle_too_many('verify', 20, 10)) {
        $error = 'محاولات كثيرة، انتظر بضع دقائق ثم حاول مجدداً.';
    } else {
        throttle_hit('verify');
        $m = q_row('SELECT * FROM members WHERE membership_no = ?', [$no]);
        if ($m && hash_equals(member_verify_code($m), $code)) {
            $data = json_decode((string) $m['data'], true) ?: [];
            $expired = $m['expires_at'] && strtotime($m['expires_at']) < strtotime('today');
            $state = match (true) {
                $m['status'] === 'rejected' => ['غير صالحة', 'bad', 'هذه البطاقة أُلغيت من قبل الإدارة.'],
                $expired                    => ['منتهية', 'warn', 'انتهت صلاحية هذه البطاقة بتاريخ ' . ar_date($m['expires_at']) . '.'],
                $m['status'] === 'pending'  => ['قيد المراجعة', 'warn', 'البطاقة صادرة وطلب العضوية قيد المراجعة.'],
                default                     => ['فعّالة', 'ok', 'بطاقة عضوية صحيحة وسارية المفعول.'],
            };
            $result = ['m' => $m, 'type' => $data['membership_type'] ?? '', 'state' => $state];
        } else {
            $error = 'لا توجد بطاقة بهذه البيانات. تأكد من الرقم والرمز.';
        }
    }
}

site_header(['title' => 'التحقق من بطاقة عضوية', 'canonical' => url('verify'), 'noindex' => $no !== '']);
?>
<section class="page-hero">
  <div class="wrap">
    <h1>التحقق من بطاقة عضوية</h1>
    <p>أدخل رقم العضوية ورمز التحقق المطبوعَين على البطاقة للتأكد من صحتها.</p>
  </div>
</section>
<div class="wrap verify">
  <form class="verify-form" method="get" action="<?= e(url('verify')) ?>">
    <?php if (!pretty_urls()): ?><input type="hidden" name="r" value="verify"><?php endif; ?>
    <div class="field"><label for="v-no">رقم العضوية</label><input id="v-no" name="no" value="<?= e($no) ?>" dir="ltr" placeholder="MD-2026-0001" required></div>
    <div class="field"><label for="v-code">رمز التحقق</label><input id="v-code" name="code" value="<?= e($code) ?>" dir="ltr" maxlength="8" placeholder="XXXXXXXX" required></div>
    <button class="btn btn-primary" type="submit"><?= icon('shield') ?> تحقّق</button>
  </form>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <?php if ($result): $m = $result['m']; [$label, $cls, $msg] = $result['state']; ?>
    <div class="verify-result is-<?= $cls ?>">
      <span class="verify-badge"><?= icon($cls === 'ok' ? 'check' : 'shield') ?> <?= e($label) ?></span>
      <p><?= e($msg) ?></p>
      <dl>
        <div><dt>الاسم</dt><dd><?= e($m['full_name']) ?></dd></div>
        <div><dt>رقم العضوية</dt><dd dir="ltr"><?= e($m['membership_no']) ?></dd></div>
        <?php if ($result['type']): ?><div><dt>نوع العضوية</dt><dd><?= e($result['type']) ?></dd></div><?php endif; ?>
        <div><dt>تاريخ الإصدار</dt><dd><?= e(ar_date($m['issued_at'])) ?></dd></div>
        <div><dt>صالحة حتى</dt><dd><?= e(ar_date($m['expires_at'])) ?></dd></div>
      </dl>
    </div>
  <?php endif; ?>
</div>
<?php site_footer();
