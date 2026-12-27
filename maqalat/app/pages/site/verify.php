<?php
/** التحقق من صحة هوية عضو برقمها ورمز التحقق المطبوع عليها (أو بمسح رمز QR على الهوية) */
require_once APP_ROOT . '/app/lib/card.php';

if (opt('verify_enabled') !== '1') {
    abort(404);
}
$no = strtoupper(trim(latin_digits(mb_substr((string) ($params['vno'] ?? $_GET['no'] ?? ''), 0, 40))));
$code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($params['vcode'] ?? $_GET['code'] ?? '')));
$result = null;
$error = '';

if ($no !== '' || $code !== '') {
    if ($no === '' || strlen($code) !== 8) {
        $error = 'أدخل رقم العضوية ورمز التحقق المكوّن من 8 خانات كما يظهران على الهوية.';
    } elseif (throttle_too_many('verify', 30, 10)) {
        $error = 'محاولات كثيرة، انتظر بضع دقائق ثم حاول مجدداً.';
    } else {
        throttle_hit('verify');
        $m = q_row('SELECT * FROM members WHERE membership_no = ?', [$no]);
        if ($m && $m['token'] && hash_equals(member_verify_code($m), $code)) {
            $data = json_decode((string) $m['data'], true) ?: [];
            [$label, $cls] = membership_state($m);
            $msg = match ($cls) {
                'ok'  => 'هوية صحيحة وعضوية سارية المفعول في ' . site_name() . '.',
                'bad' => 'هذه الهوية أُلغيت من قبل إدارة المؤسسة.',
                default => $m['status'] === 'pending' ? 'الطلب مسجّل وقيد المراجعة لدى إدارة المؤسسة.' : 'العضوية منتهية وغير مجددة، والمؤسسة غير مسؤولة عن أي هوية غير مجددة.',
            };
            $photo = '';
            $photoPath = $m['photo'] ? STORAGE . '/photos/' . basename($m['photo']) : '';
            if ($cls === 'ok' && $photoPath && is_file($photoPath)) {
                $photo = 'data:' . (getimagesize($photoPath)['mime'] ?? 'image/jpeg') . ';base64,' . base64_encode((string) file_get_contents($photoPath));
            }
            $result = compact('m', 'data', 'label', 'cls', 'msg', 'photo');
        } else {
            $error = 'لا توجد هوية بهذه البيانات. تأكد من رقم العضوية ورمز التحقق.';
        }
    }
}

site_header(['title' => 'التحقق من هوية عضو', 'canonical' => url('verify'), 'noindex' => $no !== '']);
page_hero('التحقق من هوية عضو', 'أدخل رقم العضوية ورمز التحقق المطبوعَين على هوية المؤسسة، أو امسح رمز QR الموجود على الهوية.');
?>
<div class="wrap verify">
  <form class="verify-form" method="get" action="<?= e(url('verify')) ?>">
    <?php if (!pretty_urls()): ?><input type="hidden" name="r" value="verify"><?php endif; ?>
    <div class="field"><label for="v-no">رقم العضوية</label><input id="v-no" name="no" value="<?= e($no) ?>" dir="ltr" placeholder="مثال: 125" required></div>
    <div class="field"><label for="v-code">رمز التحقق</label><input id="v-code" name="code" value="<?= e($code) ?>" dir="ltr" maxlength="8" placeholder="XXXXXXXX" required></div>
    <button class="btn btn-primary" type="submit"><?= icon('shield') ?> تحقّق</button>
  </form>
  <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <?php if ($result): $m = $result['m']; ?>
    <div class="verify-result is-<?= $result['cls'] ?>" role="status">
      <div class="verify-top">
        <?php if ($result['photo']): ?><img class="verify-photo" src="<?= e($result['photo']) ?>" alt="صورة العضو"><?php endif; ?>
        <div>
          <span class="verify-badge"><?= icon($result['cls'] === 'ok' ? 'check' : 'shield') ?> <?= e($result['label']) ?></span>
          <p><?= e($result['msg']) ?></p>
        </div>
      </div>
      <dl>
        <div><dt>الاسم</dt><dd><?= e($m['full_name']) ?></dd></div>
        <div><dt>رقم العضوية</dt><dd dir="ltr"><?= e($m['membership_no']) ?></dd></div>
        <?php if ($m['role_title']): ?><div><dt>الصفة</dt><dd><?= e($m['role_title']) ?></dd></div><?php endif; ?>
        <?php if (!empty($result['data']['membership_type'])): ?><div><dt>نوع العضوية</dt><dd><?= e($result['data']['membership_type']) ?></dd></div><?php endif; ?>
        <?php if ($m['issued_at']): ?><div><dt>تاريخ الإصدار</dt><dd><?= e(ar_date($m['issued_at'])) ?></dd></div><?php endif; ?>
        <?php if ($m['expires_at']): ?><div><dt>صالحة حتى</dt><dd><?= e(ar_date($m['expires_at'])) ?></dd></div><?php endif; ?>
      </dl>
    </div>
  <?php endif; ?>
</div>
<?php site_footer();
