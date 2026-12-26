<?php
/** الملف الشخصي */
$u = current_user();
$errors = [];
if (is_post()) {
    csrf_verify();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $bio = trim(mb_substr((string) ($_POST['bio'] ?? ''), 0, 600));
    if ($name === '') {
        $errors['name'] = 'الاسم مطلوب.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'البريد الإلكتروني غير صحيح.';
    }
    $avatar = $u['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        try {
            $avatar = store_public_image($_FILES['avatar'], 'avatars', 400);
        } catch (RuntimeException $e) {
            $errors['avatar'] = $e->getMessage();
        }
    } elseif (!empty($_POST['remove_avatar'])) {
        $avatar = '';
    }
    $newPass = (string) ($_POST['new_password'] ?? '');
    if ($newPass !== '') {
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $u['password_hash'])) {
            $errors['current_password'] = 'كلمة المرور الحالية غير صحيحة.';
        } elseif ($err = validate_password($newPass)) {
            $errors['new_password'] = $err;
        } elseif ($newPass !== ($_POST['confirm_password'] ?? '')) {
            $errors['confirm_password'] = 'تأكيد كلمة المرور غير مطابق.';
        }
    }
    if (!$errors) {
        if ($avatar !== $u['avatar']) {
            delete_public_file($u['avatar']);
        }
        q('UPDATE users SET name = ?, email = ?, bio = ?, avatar = ? WHERE id = ?', [$name, $email, $bio, $avatar, $u['id']]);
        if ($newPass !== '') {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($newPass, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
        }
        flash('success', 'حُفظت بيانات حسابك.');
        redirect(admin_url('profile'));
    }
}
$v = fn($k) => e($_POST[$k] ?? $u[$k] ?? '');
$err = fn($k) => isset($errors[$k]) ? '<p class="field-error">' . e($errors[$k]) . '</p>' : '';
admin_header('حسابي', 'profile');
?>
<form method="post" enctype="multipart/form-data" class="panel form-panel narrow">
  <?= csrf_field() ?>
  <h2 class="form-title">البيانات الظاهرة للقرّاء</h2>
  <div class="avatar-edit">
    <?= avatar_html($u['name'], $u['avatar'], 'avatar-xl') ?>
    <div class="field">
      <label for="avatar">الصورة الشخصية</label>
      <?= file_pick('avatar', 'image/jpeg,image/png,image/webp', 'avatar') ?>
      <?php if ($u['avatar']): ?><label class="check"><input type="checkbox" name="remove_avatar" value="1"> إزالة الصورة</label><?php endif; ?>
      <?= $err('avatar') ?>
    </div>
  </div>
  <div class="field-grid">
    <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>"><label for="name">الاسم الظاهر</label><input id="name" name="name" value="<?= $v('name') ?>" required><?= $err('name') ?></div>
    <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>"><label for="email">البريد الإلكتروني</label><input id="email" type="email" name="email" value="<?= $v('email') ?>" dir="ltr"><?= $err('email') ?></div>
    <div class="field field-full"><label for="bio">نبذة عنك <small>(تظهر أسفل مقالاتك وفي صفحتك)</small></label><textarea id="bio" name="bio" rows="3" maxlength="600"><?= $v('bio') ?></textarea></div>
  </div>
  <h2 class="form-title">تغيير كلمة المرور <small>(اتركها فارغة إن لم ترد التغيير)</small></h2>
  <div class="field-grid">
    <div class="field field-full<?= isset($errors['current_password']) ? ' has-error' : '' ?>"><label for="cp">كلمة المرور الحالية</label><input id="cp" type="password" name="current_password" autocomplete="current-password" dir="ltr"><?= $err('current_password') ?></div>
    <div class="field<?= isset($errors['new_password']) ? ' has-error' : '' ?>"><label for="np">كلمة المرور الجديدة</label><input id="np" type="password" name="new_password" autocomplete="new-password" dir="ltr"><?= $err('new_password') ?></div>
    <div class="field<?= isset($errors['confirm_password']) ? ' has-error' : '' ?>"><label for="cf">تأكيد كلمة المرور</label><input id="cf" type="password" name="confirm_password" autocomplete="new-password" dir="ltr"><?= $err('confirm_password') ?></div>
  </div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">حفظ</button><span class="muted">اسم المستخدم: <b dir="ltr"><?= e($u['username']) ?></b></span></div>
</form>
<?php admin_footer();
