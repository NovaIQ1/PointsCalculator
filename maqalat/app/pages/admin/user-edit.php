<?php
/** إضافة مستخدم أو تعديله */
$me = current_user();
$id = (int) ($_GET['id'] ?? 0);
$user = ['id' => 0, 'name' => '', 'username' => '', 'email' => '', 'bio' => '', 'avatar' => '', 'is_admin' => 0, 'permissions' => 'posts.write', 'is_active' => 1];
if ($id) {
    $user = q_row('SELECT * FROM users WHERE id = ?', [$id]) ?? abort(404, 'المستخدم غير موجود.');
}
$isSelf = $id === (int) $me['id'];
$errors = [];

if (is_post()) {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'delete' && $id && !$isSelf) {
        q('DELETE FROM users WHERE id = ?', [$id]);
        log_activity('حذف مستخدماً', $user['name']);
        flash('success', 'حُذف المستخدم. مقالاته باقية بدون كاتب.');
        redirect(admin_url('users'));
    }
    $in = [
        'name'      => trim((string) ($_POST['name'] ?? '')),
        'username'  => strtolower(trim((string) ($_POST['username'] ?? ''))),
        'email'     => trim((string) ($_POST['email'] ?? '')),
        'bio'       => trim(mb_substr((string) ($_POST['bio'] ?? ''), 0, 600)),
        'is_admin'  => $isSelf ? 1 : (int) !empty($_POST['is_admin']),
        'is_active' => $isSelf ? 1 : (int) !empty($_POST['is_active']),
        'permissions' => implode(',', array_intersect((array) ($_POST['perms'] ?? []), array_keys(PERMISSIONS))),
    ];
    if ($isSelf && !$me['is_admin']) {
        $in['is_admin'] = 0;
    }
    $pass = (string) ($_POST['password'] ?? '');
    if ($in['name'] === '') {
        $errors['name'] = 'الاسم مطلوب.';
    }
    if (!preg_match('/^[a-z0-9_.]{3,40}$/', $in['username'])) {
        $errors['username'] = 'اسم المستخدم: 3–40 حرفاً إنجليزياً أو أرقام أو _ .';
    } elseif (q_value('SELECT id FROM users WHERE username = ? AND id <> ?', [$in['username'], $id])) {
        $errors['username'] = 'اسم المستخدم مستخدم من قبل.';
    }
    if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'البريد الإلكتروني غير صحيح.';
    }
    if (!$id || $pass !== '') {
        if ($err = validate_password($pass)) {
            $errors['password'] = $err;
        }
    }
    if (!$errors) {
        if ($id) {
            q('UPDATE users SET name = ?, username = ?, email = ?, bio = ?, is_admin = ?, is_active = ?, permissions = ? WHERE id = ?',
                [$in['name'], $in['username'], $in['email'], $in['bio'], $in['is_admin'], $in['is_active'], $in['permissions'], $id]);
            if ($pass !== '') {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
            }
            flash('success', 'حُفظت بيانات المستخدم.');
        } else {
            q('INSERT INTO users (name, username, email, bio, is_admin, is_active, permissions, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$in['name'], $in['username'], $in['email'], $in['bio'], $in['is_admin'], $in['is_active'], $in['permissions'], password_hash($pass, PASSWORD_DEFAULT)]);
            $id = (int) db()->lastInsertId();
            log_activity('أضاف مستخدماً', $in['name'], admin_url('user-edit', ['id' => $id]));
            flash('success', 'أُضيف المستخدم. أرسل له اسم المستخدم وكلمة المرور ورابط الدخول: ' . full_url(admin_url('login')));
        }
        redirect(admin_url('users'));
    }
    $user = array_merge($user, $in);
}
$userPerms = array_filter(explode(',', (string) $user['permissions']));
$err = fn($k) => isset($errors[$k]) ? '<p class="field-error">' . e($errors[$k]) . '</p>' : '';
$cls = fn($k) => isset($errors[$k]) ? ' has-error' : '';
admin_header($id ? 'تعديل مستخدم' : 'مستخدم جديد', 'users');
?>
<form method="post" class="panel form-panel narrow" autocomplete="off">
  <?= csrf_field() ?>
  <h2 class="form-title">الحساب</h2>
  <div class="field-grid">
    <div class="field<?= $cls('name') ?>"><label for="u-name">الاسم الظاهر</label><input id="u-name" name="name" value="<?= e($user['name']) ?>" required><?= $err('name') ?></div>
    <div class="field<?= $cls('username') ?>"><label for="u-user">اسم المستخدم (للدخول)</label><input id="u-user" name="username" value="<?= e($user['username']) ?>" required dir="ltr" pattern="[a-zA-Z0-9_.]{3,40}"><?= $err('username') ?></div>
    <div class="field<?= $cls('email') ?>"><label for="u-email">البريد الإلكتروني</label><input id="u-email" type="email" name="email" value="<?= e($user['email']) ?>" dir="ltr"><?= $err('email') ?></div>
    <div class="field<?= $cls('password') ?>"><label for="u-pass">كلمة المرور <?= $id ? '<small>(اتركها فارغة لعدم التغيير)</small>' : '' ?></label>
      <div class="pass-wrap"><input id="u-pass" type="text" name="password" dir="ltr" autocomplete="new-password" <?= $id ? '' : 'required' ?> minlength="8"><button type="button" class="btn btn-sm" data-gen-pass>توليد</button></div><?= $err('password') ?></div>
    <div class="field field-full"><label for="u-bio">نبذة <small>(تظهر أسفل مقالاته)</small></label><textarea id="u-bio" name="bio" rows="2" maxlength="600"><?= e($user['bio']) ?></textarea></div>
  </div>

  <h2 class="form-title">الصلاحيات</h2>
  <?php if ($isSelf): ?>
    <p class="muted">لا يمكنك تغيير صلاحياتك أو إيقاف حسابك بنفسك.</p>
  <?php else: ?>
    <label class="check check-card"><input type="checkbox" name="is_admin" value="1" <?= $user['is_admin'] ? 'checked' : '' ?> data-admin-toggle><span><b>المدير العام</b><small>يتحكم بكل شيء: الموافقة على المقالات وحذفها، المستخدمون وصلاحياتهم، الأعضاء، الإعدادات وقالب الهوية.</small></span></label>
    <div class="perm-box" data-perm-box>
      <div class="presets"><span class="muted">قوالب جاهزة:</span>
        <?php foreach (PERMISSION_PRESETS as $name => $list): ?><button type="button" class="chip" data-preset="<?= e(implode(',', $list)) ?>"><?= e($name) ?></button><?php endforeach; ?>
      </div>
      <div class="perm-grid">
        <?php foreach (PERMISSIONS as $key => [$label, $desc]): ?>
          <label class="check check-card"><input type="checkbox" name="perms[]" value="<?= e($key) ?>" <?= in_array($key, $userPerms, true) ? 'checked' : '' ?>><span><b><?= e($label) ?></b><small><?= e($desc) ?></small></span></label>
        <?php endforeach; ?>
      </div>
    </div>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= $user['is_active'] ? 'checked' : '' ?>> الحساب فعّال (ألغِ التحديد لإيقاف دخوله)</label>
  <?php endif; ?>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit"><?= $id ? 'حفظ' : 'إضافة المستخدم' ?></button>
    <a class="btn btn-ghost" href="<?= e(admin_url('users')) ?>">إلغاء</a>
    <?php if ($id && !$isSelf): ?>
      <button class="link-danger push-end" type="submit" name="action" value="delete" formnovalidate data-confirm-btn="حذف المستخدم «<?= e($user['name']) ?>»؟ مقالاته ستبقى بدون كاتب."><?= admin_icon('trash') ?> حذف المستخدم</button>
    <?php endif; ?>
  </div>
</form>
<?php admin_footer();
