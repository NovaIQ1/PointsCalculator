<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/card.php';
require __DIR__ . '/includes/mailer.php';

$errors = [];
$old = [];
$open = setting('membership_open', '1') === '1';

if (is_post() && $open) {
    csrf_check();
    $old = $_POST;
    [$data, $errors] = validate_membership($_POST);

    // حماية من السبام: حقل مخفي + حد أقصى للطلبات من نفس العنوان
    if (!empty($_POST['website'])) {
        $errors['_form'] = 'تعذّر إرسال الطلب.';
    }
    $recent = (int) q('SELECT COUNT(*) FROM members WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [client_ip()])->fetchColumn();
    if ($recent >= 5) {
        $errors['_form'] = 'تم إرسال عدد كبير من الطلبات من جهازك، يرجى المحاولة لاحقاً.';
    }

    if (!$errors) {
        $dup = q("SELECT COUNT(*) FROM members WHERE status <> 'rejected' AND (phone = ? OR (email <> '' AND email = ?))",
            [$data['phone'] ?? '', $data['email'] ?? ''])->fetchColumn();
        if ($dup) {
            $errors['_form'] = 'يوجد طلب عضوية مسجّل مسبقاً بنفس رقم الهاتف أو البريد الإلكتروني.';
        }
    }

    $photoName = null;
    $photoField = array_values(array_filter(membership_data_fields(), fn($f) => $f['type'] === 'photo'))[0] ?? null;
    if (!$errors && $photoField) {
        $file = $_FILES[$photoField['name']] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            if (!empty($photoField['required'])) {
                $errors[$photoField['name']] = 'يرجى رفع صورة شخصية.';
            }
        } else {
            try {
                $photoName = save_uploaded_image($file, STORAGE . '/photos', 900);
            } catch (RuntimeException $ex) {
                $errors[$photoField['name']] = $ex->getMessage();
            }
        }
    }

    if (!$errors) {
        $token = random_token(20);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            q('INSERT INTO members (token, full_name, phone, email, photo, data, ip) VALUES (?, ?, ?, ?, ?, ?, ?)', [
                $token,
                $data['full_name'] ?? '',
                $data['phone'] ?? null,
                $data['email'] ?? null,
                $photoName,
                json_encode($data, JSON_UNESCAPED_UNICODE),
                client_ip(),
            ]);
            $id = (int) $pdo->lastInsertId();
            $no = sprintf('%s-%s-%04d', config('membership_prefix', 'IREA'), date('Y'), $id);
            q('UPDATE members SET membership_no = ? WHERE id = ?', [$no, $id]);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        $member = q('SELECT * FROM members WHERE id = ?', [$id])->fetch();
        try {
            $card = generate_member_card($member);
            q('UPDATE members SET card_file = ? WHERE id = ?', [$card, $id]);
            $member['card_file'] = $card;
            if (notify_new_member($member)) {
                q('UPDATE members SET notified = 1 WHERE id = ?', [$id]);
            }
        } catch (Throwable $ex) {
            error_log('IREA card/notify error: ' . $ex->getMessage());
        }

        $_SESSION['my_member_token'] = $token;
        redirect('membership-done.php?t=' . $token);
    }
}

$pageTitle = 'طلب العضوية';
$active = 'membership';
require __DIR__ . '/includes/layout/header.php';
?>
<section class="page-hero">
  <div class="container">
    <span class="kicker kicker-light">انضم إلينا</span>
    <h1>استمارة طلب العضوية</h1>
    <p>املأ المعلومات التالية بدقة. بعد الإرسال ستصدر بطاقة عضويتك فوراً ويمكنك تحميلها.</p>
  </div>
</section>

<section class="section">
  <div class="container form-layout">
    <aside class="form-aside">
      <div class="aside-card">
        <h3>قبل أن تبدأ</h3>
        <ul class="checklist">
          <li>جهّز صورة شخصية حديثة وواضحة بخلفية فاتحة.</li>
          <li>اكتب اسمك كما تريد أن يظهر على البطاقة.</li>
          <li>الحقول المؤشرة بـ <span class="req">*</span> مطلوبة.</li>
        </ul>
      </div>
      <div class="aside-card card-preview-mini">
        <img src="<?= asset('card/default-template.png') ?>" alt="نموذج بطاقة العضوية">
        <p>نموذج من بطاقة العضوية التي ستحصل عليها.</p>
      </div>
    </aside>

    <div class="form-card">
      <?php if (!$open): ?>
        <div class="alert alert-warning">استقبال طلبات العضوية متوقف حالياً. يرجى المحاولة لاحقاً.</div>
      <?php else: ?>
        <?php if ($errors): ?>
          <div class="alert alert-error"><?= e($errors['_form'] ?? 'يرجى تصحيح الحقول المؤشرة أدناه.') ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="member-form" novalidate>
          <?= csrf_field() ?>
          <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="fields">
            <?php foreach (membership_fields() as $f): ?>
              <?= render_field($f, $old, $errors) ?>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn btn-sun btn-lg btn-block">إرسال الطلب وإصدار البطاقة</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
