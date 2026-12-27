<?php
/** استمارة الانتماء والتجديد (معالج من 3 خطوات) */
require_once APP_ROOT . '/app/lib/card.php';
require_once APP_ROOT . '/app/lib/mailer.php';
require_once APP_ROOT . '/app/lib/members.php';

$open = opt('membership_open') === '1';
$steps = membership_steps();
$old = [];
$errors = [];

if (is_post() && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    // تجاوز الطلب الحد المسموح على الخادم (post_max_size) فأفرغ PHP البيانات
    $errors['_form'] = 'مجموع حجم الملفات المرفوعة أكبر من المسموح على الخادم. ارفع صوراً أصغر حجماً ثم أعد المحاولة.';
} elseif (is_post() && $open) {
    csrf_verify();
    [$data, $errors] = validate_membership($_POST);
    $old = $data;

    if (!empty($_POST['website'])) { // فخ للبرامج الآلية
        $errors['_form'] = 'تعذّر إرسال الطلب.';
    } elseif (throttle_too_many('join', 5, 60)) {
        $errors['_form'] = 'أرسلت عدة طلبات خلال وقت قصير. حاول مرة أخرى بعد ساعة.';
    } else {
        // نحفظ كل ملف صحيح فوراً حتى لا يعيد المتقدم رفعه إذا وُجد خطأ في حقل آخر
        foreach (membership_data_fields() as $f) {
            if (!in_array($f['type'], ['photo', 'file'], true) || !field_visible($f, $data)) {
                continue;
            }
            $name = $f['name'];
            $up = $_FILES[$name] ?? null;
            $stash = join_stash();
            if ($up && ($up['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    $saved = $f['type'] === 'photo' ? save_uploaded_image($up, STORAGE . '/photos', 1000) : save_member_document($up);
                    join_stash_put($name, $f['type'], $saved, (string) $up['name']);
                } catch (RuntimeException $e) {
                    $errors[$name] = $e->getMessage();
                }
            } elseif (empty($stash[$name]) && !empty($f['required'])) {
                $errors[$name] = $f['type'] === 'photo' ? 'يرجى اختيار صورة شخصية.' : 'يرجى رفع «' . $f['label'] . '».';
            }
        }
    }

    $phone = (string) ($data[MEMBER_PHONE_FIELD] ?? '');
    if (!$errors && $phone !== '') {
        $dup = q_row("SELECT membership_no FROM members WHERE status = 'pending' AND phone = ? LIMIT 1", [$phone]);
        if ($dup) {
            $errors['_form'] = 'يوجد طلب قيد المراجعة مسجّل بنفس رقم الهاتف (رقم ' . $dup['membership_no'] . '). إذا كنت تحتاج تعديله تواصل مع إدارة المؤسسة.';
        }
    }

    if (!$errors) {
        $stash = join_stash();
        foreach (membership_file_fields() as $f) {
            $data[$f['name']] = field_visible($f, $data) ? ($stash[$f['name']]['file'] ?? '') : '';
        }
        $photoName = $stash[MEMBER_PHOTO_FIELD]['file'] ?? '';
        $token = random_token(20);
        $issued = date('Y-m-d');
        $expires = date('Y-m-d', strtotime('+' . membership_validity_months() . ' months'));
        $id = insert_member_with_number([
            'token' => $token, 'full_name' => $data[MEMBER_NAME_FIELD], 'phone' => $phone, 'photo' => $photoName,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'ip' => client_ip(),
            'issued_at' => $issued, 'expires_at' => $expires, 'source' => 'form', 'status' => 'pending', 'role_title' => '',
        ]);
        join_stash_clear(false);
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
        if (random_int(1, 10) === 1) {
            cleanup_orphan_uploads();
        }
        redirect(url('join/done/' . $token));
    }
}

$stash = join_stash();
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

site_header(['title' => 'استمارة الانتماء والتجديد', 'active' => 'join', 'canonical' => url('join'),
    'description' => 'استمارة الانتماء والتجديد للحصول على عضوية وهوية ' . site_name() . '.']);
?>

<section class="page-hero page-hero-join">
  <div class="wrap">
    <nav class="crumbs" aria-label="مسار التنقل"><a href="<?= e(url()) ?>">الرئيسية</a><span>/</span><span>استمارة الانتماء والتجديد</span></nav>
    <h1>استمارة الانتماء والتجديد</h1>
    <p>للحصول على عضوية وهوية المؤسسة أو تجديدها. املأ الاستمارة وارفع المستمسكات الرسمية، وستراجع إدارة المؤسسة طلبك.</p>
  </div>
</section>

<div class="wrap join-layout">
<?php if (!$open): ?>
  <div class="empty-block">
    <?= icon('card', 'icon-xl') ?>
    <h2>استقبال الطلبات متوقف حالياً</h2>
    <p>للاستفسار عن موعد استقبال طلبات الانتماء والتجديد تواصل مع إدارة المؤسسة.</p>
    <a class="btn btn-primary" href="<?= e(url('contact')) ?>">اتصل بنا</a>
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

    <?php if (!empty($errors['_form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['_form']) ?></div>
    <?php elseif ($errors): ?><div class="alert alert-error" role="alert">يرجى تصحيح الحقول المؤشرة بالأحمر.<?= $stash ? ' الملفات التي رفعتها محفوظة ولا داعي لرفعها مجدداً.' : '' ?></div><?php endif; ?>

    <?php foreach ($steps as $i => $s): ?>
    <fieldset class="step" data-step="<?= $i ?>">
      <legend><span class="legend-num"><?= $i + 1 ?>/<?= count($steps) ?></span> <?= e($s['title']) ?></legend>
      <p class="step-hint"><?= e($s['hint']) ?></p>
      <div class="field-grid">
        <?php foreach ($s['fields'] as $f): echo render_field($f, $old, $errors, $stash); endforeach; ?>
      </div>
    </fieldset>
    <?php endforeach; ?>

    <div class="wizard-actions">
      <button type="button" class="btn btn-ghost" data-prev><?= icon('arrow-r', 'icon-sm') ?> السابق</button>
      <button type="button" class="btn btn-primary" data-next>التالي <?= icon('arrow', 'icon-sm') ?></button>
      <button type="submit" class="btn btn-accent" data-submit><?= icon('check') ?> إرسال الطلب</button>
    </div>
    <p class="form-note">الحقول المؤشرة بـ <span class="req">*</span> مطلوبة. بياناتك ومستمسكاتك لا تُعرض علناً وتُستخدم لأغراض العضوية فقط.</p>
  </form>

  <aside class="join-aside">
    <div class="aside-box">
      <h2><?= icon('list') ?> قبل أن تبدأ</h2>
      <p>جهّز صوراً واضحة للمستمسكات التالية:</p>
      <ul class="doc-list">
        <?php foreach (required_documents() as $d): ?><li><?= icon('check') ?> <?= e($d) ?></li><?php endforeach; ?>
      </ul>
      <p class="aside-note"><b>للتجديد:</b> رقم العضوية وتاريخها، وصورة الهوية السابقة إن وجدت.</p>
    </div>
    <div class="aside-box aside-links">
      <a href="<?= e(url('conditions')) ?>"><?= icon('shield') ?> <span><b>شروط الانتماء</b><small>اطّلع على الشروط قبل التقديم</small></span></a>
      <a href="<?= e(url('privileges')) ?>"><?= icon('star') ?> <span><b>امتيازات العضوية</b><small>الحقوق التي يتمتع بها الأعضاء</small></span></a>
    </div>
  </aside>
<?php endif; ?>
</div>

<?php site_footer();
