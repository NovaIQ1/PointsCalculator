<?php
/** استمارة العضوية (معالج من 3 خطوات) */
require_once APP_ROOT . '/app/lib/card.php';
require_once APP_ROOT . '/app/lib/mailer.php';

$open = setting('membership_open', '1') === '1';
$steps = membership_steps();
$old = [];
$errors = [];

if (is_post() && $open) {
    csrf_verify();
    [$data, $errors] = validate_membership($_POST);
    $old = $data;

    if (!empty($_POST['website'])) { // فخ للبرامج الآلية
        $errors['_form'] = 'تعذّر إرسال الطلب.';
    } elseif (throttle_too_many('join', 5, 60)) {
        $errors['_form'] = 'أرسلت عدة طلبات خلال وقت قصير. حاول مرة أخرى بعد ساعة.';
    }

    $phone = (string) ($data['phone'] ?? '');
    $email = (string) ($data['email'] ?? '');
    if (!$errors && ($phone !== '' || $email !== '')) {
        $dup = q_row("SELECT membership_no, status FROM members WHERE status <> 'rejected' AND ((phone <> '' AND phone = ?) OR (email <> '' AND email = ?)) LIMIT 1", [$phone, $email]);
        if ($dup) {
            $errors['_form'] = 'يوجد طلب عضوية مسجّل بنفس رقم الهاتف أو البريد الإلكتروني (' . $dup['membership_no'] . '). إذا كنت تحتاج تعديله تواصل معنا.';
        }
    }

    $photoName = '';
    if (!$errors) {
        try {
            $photoName = save_uploaded_image($_FILES['photo'] ?? [], STORAGE . '/photos', 1000);
        } catch (RuntimeException $e) {
            $errors['photo'] = $e->getMessage();
        }
    } elseif (empty($_FILES['photo']['name'])) {
        $errors['photo'] ??= 'يرجى اختيار صورة شخصية.';
    } else {
        $errors['photo'] ??= 'أعد اختيار الصورة بعد تصحيح الأخطاء.';
    }

    if (!$errors) {
        $token = random_token(20);
        $issued = date('Y-m-d');
        $expires = date('Y-m-d', strtotime('+' . membership_validity_months() . ' months'));
        $pdo = db();
        $pdo->beginTransaction();
        try {
            q('INSERT INTO members (token, full_name, phone, email, photo, data, ip, issued_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $token, $data['full_name'], $phone, $email, $photoName,
                json_encode($data, JSON_UNESCAPED_UNICODE), client_ip(), $issued, $expires,
            ]);
            $id = (int) $pdo->lastInsertId();
            $prefix = preg_replace('/[^A-Za-z0-9]/', '', (string) setting('membership_prefix', 'MD')) ?: 'MD';
            $no = sprintf('%s-%s-%04d', strtoupper($prefix), date('Y'), $id);
            q('UPDATE members SET membership_no = ? WHERE id = ?', [$no, $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            @unlink(STORAGE . '/photos/' . $photoName);
            throw $e;
        }
        throttle_hit('join');

        $member = q_row('SELECT * FROM members WHERE id = ?', [$id]);
        try {
            $card = generate_member_card($member);
            q('UPDATE members SET card_file = ? WHERE id = ?', [$card, $id]);
            $member['card_file'] = $card;
            if (notify_new_member($member)) {
                q('UPDATE members SET notified = 1 WHERE id = ?', [$id]);
            }
        } catch (Throwable $e) {
            error_log('member card/notify: ' . $e->getMessage());
        }
        redirect(url('join/done/' . $token));
    }
}

// الخطوة التي فيها أول خطأ
$errorStep = 0;
foreach ($steps as $i => $s) {
    foreach ($s['fields'] as $f) {
        if (isset($errors[$f['name']])) {
            $errorStep = $i;
            break 2;
        }
    }
}

site_header(['title' => 'طلب العضوية', 'active' => 'join', 'canonical' => url('join'),
    'description' => 'املأ استمارة العضوية في ' . site_name() . ' واحصل على بطاقة عضوية رقمية فوراً.']);
?>

<section class="join-hero">
  <div class="wrap">
    <span class="eyebrow">العضوية</span>
    <h1>انضم إلى <?= e(site_name()) ?></h1>
    <p>ثلاث خطوات قصيرة، وبعدها تصدر بطاقة عضويتك الرقمية باسمك وصورتك مباشرة.</p>
  </div>
</section>

<div class="wrap join-layout">
<?php if (!$open): ?>
  <div class="empty-block">
    <?= icon('card', 'icon-xl') ?>
    <h2>باب العضوية مغلق حالياً</h2>
    <p>نستقبل طلبات العضوية في فترات محددة، تابعنا ليصلك موعد فتح الباب.</p>
    <a class="btn btn-ghost" href="<?= e(url()) ?>">العودة للرئيسية</a>
  </div>
<?php else: ?>
  <form class="join-form" method="post" enctype="multipart/form-data" novalidate data-wizard data-start="<?= $errorStep ?>">
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label>اترك هذا الحقل فارغاً <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    <ol class="steps" aria-label="خطوات الاستمارة">
      <?php foreach ($steps as $i => $s): ?>
        <li data-step-tab="<?= $i ?>"><span class="step-num"><?= $i + 1 ?></span><span class="step-name"><?= e($s['title']) ?></span></li>
      <?php endforeach; ?>
    </ol>

    <?php if (!empty($errors['_form'])): ?><div class="alert alert-error"><?= e($errors['_form']) ?></div>
    <?php elseif ($errors): ?><div class="alert alert-error">يرجى تصحيح الحقول المؤشرة بالأحمر.</div><?php endif; ?>

    <?php foreach ($steps as $i => $s): ?>
    <fieldset class="step" data-step="<?= $i ?>">
      <legend><span class="legend-num"><?= $i + 1 ?>/<?= count($steps) ?></span> <?= e($s['title']) ?></legend>
      <p class="step-hint"><?= e($s['hint']) ?></p>
      <div class="field-grid">
        <?php foreach ($s['fields'] as $f): echo render_field($f, $old, $errors); endforeach; ?>
      </div>
    </fieldset>
    <?php endforeach; ?>

    <div class="wizard-actions">
      <button type="button" class="btn btn-ghost" data-prev><?= icon('arrow-r', 'icon-sm') ?> السابق</button>
      <button type="button" class="btn btn-primary" data-next>التالي <?= icon('arrow', 'icon-sm') ?></button>
      <button type="submit" class="btn btn-accent" data-submit><?= icon('card') ?> إرسال وإصدار البطاقة</button>
    </div>
    <p class="form-note">الحقول المؤشرة بـ <span class="req">*</span> مطلوبة. بياناتك لا تُعرض علناً وتُستخدم لأغراض العضوية فقط.</p>
  </form>

  <aside class="join-aside">
    <div class="live-card" aria-label="معاينة البطاقة">
      <div class="lc-band">
        <div class="lc-photo" data-live-photo><?= icon('user') ?></div>
        <small>رقم العضوية</small>
        <b>يصدر بعد الإرسال</b>
      </div>
      <div class="lc-main">
        <div class="lc-brand"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="28" height="28"><span><?= e(site_name()) ?></span></div>
        <small>الاسم</small>
        <b class="lc-name" data-live="full_name" data-empty="اسمك هنا">اسمك هنا</b>
        <div class="lc-row">
          <div><small>نوع العضوية</small><b data-live="membership_type" data-empty="—">—</b></div>
          <div><small>الاختصاص</small><b data-live="specialization" data-empty="—">—</b></div>
        </div>
      </div>
    </div>
    <p class="live-note">معاينة تقريبية تتحدّث وأنت تكتب.</p>
    <ul class="perks">
      <li><?= icon('check') ?> بطاقة رقمية بصيغة صورة تنزّلها فوراً</li>
      <li><?= icon('check') ?> رقم عضوية خاص بك ورمز للتحقق</li>
      <li><?= icon('check') ?> مراجعة الطلب من إدارة المنصة</li>
    </ul>
  </aside>
<?php endif; ?>
</div>

<?php site_footer();
