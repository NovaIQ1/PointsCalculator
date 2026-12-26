<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/_layout.php';
$me = require_login();

$errors = [];
if (is_post()) {
    csrf_check();
    $current = (string) ($_POST['current'] ?? '');
    $new = (string) ($_POST['new'] ?? '');
    $name = trim((string) ($_POST['name'] ?? ''));
    $bio = mb_substr(trim((string) ($_POST['bio'] ?? '')), 0, 600);
    if (!password_verify($current, $me['password_hash'])) {
        $errors[] = 'كلمة المرور الحالية غير صحيحة.';
    }
    if ($new !== '' && mb_strlen($new) < 8) {
        $errors[] = 'كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل.';
    }
    if ($new !== '' && $new !== ($_POST['confirm'] ?? '')) {
        $errors[] = 'تأكيد كلمة المرور غير مطابق.';
    }
    if ($name === '') {
        $errors[] = 'الاسم مطلوب.';
    }
    if (!$errors) {
        q('UPDATE users SET name = ?, bio = ? WHERE id = ?', [$name, $bio ?: null, $me['id']]);
        if ($new !== '') {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
        }
        flash('success', 'تم حفظ التغييرات.');
        redirect('admin/profile.php');
    }
}

admin_header('حسابي', 'profile');
?>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="panel pad narrow-panel stack">
  <?= csrf_field() ?>
  <label>الاسم<input name="name" required value="<?= e($me['name']) ?>"></label>
  <label>اسم المستخدم<input value="<?= e($me['username']) ?>" disabled dir="ltr"></label>
  <label>نبذة عنك (تظهر أسفل مقالاتك وفي صفحتك)<textarea name="bio" rows="3" maxlength="600"><?= e($me['bio'] ?? '') ?></textarea></label>
  <hr>
  <label>كلمة المرور الجديدة (اختياري)<input type="password" name="new" dir="ltr" autocomplete="new-password" minlength="8"></label>
  <label>تأكيد كلمة المرور الجديدة<input type="password" name="confirm" dir="ltr" autocomplete="new-password"></label>
  <hr>
  <label>كلمة المرور الحالية (مطلوبة للحفظ)<input type="password" name="current" required dir="ltr" autocomplete="current-password"></label>
  <button class="btn btn-primary">حفظ</button>
</form>
<?php admin_footer(); ?>
