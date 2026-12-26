<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/_layout.php';
$me = require_perm('admin');

$id = (int) ($_GET['id'] ?? 0);
$user = $id ? q('SELECT * FROM users WHERE id = ?', [$id])->fetch() : null;
if ($id && !$user) {
    redirect('admin/users.php');
}
$f = $user ?: ['name' => '', 'bio' => '', 'username' => '', 'email' => '', 'role' => 'staff', 'permissions' => 'articles', 'is_active' => 1];
$errors = [];

if (is_post()) {
    csrf_check();
    $f['name'] = trim((string) ($_POST['name'] ?? ''));
    $f['username'] = trim((string) ($_POST['username'] ?? ''));
    $f['bio'] = mb_substr(trim((string) ($_POST['bio'] ?? '')), 0, 600);
    $f['email'] = trim((string) ($_POST['email'] ?? ''));
    $f['role'] = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'staff';
    $f['permissions'] = implode(',', array_intersect(array_keys(PERMISSIONS), (array) ($_POST['perms'] ?? [])));
    $f['is_active'] = empty($_POST['is_active']) ? 0 : 1;
    $password = (string) ($_POST['password'] ?? '');

    if ($f['name'] === '') {
        $errors[] = 'الاسم مطلوب.';
    }
    if (!preg_match('/^[A-Za-z0-9_.\-]{3,60}$/', $f['username'])) {
        $errors[] = 'اسم المستخدم: 3 أحرف لاتينية على الأقل (حروف، أرقام، _ . -).';
    } elseif (q('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$f['username'], $id])->fetchColumn()) {
        $errors[] = 'اسم المستخدم مستخدم مسبقاً.';
    }
    if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح.';
    }
    if ((!$user || $password !== '') && mb_strlen($password) < 8) {
        $errors[] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.';
    }
    if ($user && (int) $user['id'] === (int) $me['id'] && ($f['role'] !== 'admin' || !$f['is_active'])) {
        $errors[] = 'لا يمكنك إزالة صلاحية المدير عن حسابك أو إيقافه.';
    }

    if (!$errors) {
        if ($user) {
            q('UPDATE users SET name=?, username=?, email=?, bio=?, role=?, permissions=?, is_active=? WHERE id=?',
                [$f['name'], $f['username'], $f['email'] ?: null, $f['bio'] ?: null, $f['role'], $f['permissions'], $f['is_active'], $id]);
            if ($password !== '') {
                q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            flash('success', 'تم حفظ التعديلات.');
        } else {
            q('INSERT INTO users (name, username, email, bio, password_hash, role, permissions, is_active) VALUES (?,?,?,?,?,?,?,?)',
                [$f['name'], $f['username'], $f['email'] ?: null, $f['bio'] ?: null, password_hash($password, PASSWORD_DEFAULT), $f['role'], $f['permissions'], $f['is_active']]);
            flash('success', 'تم إنشاء المستخدم. أعطه اسم المستخدم وكلمة المرور ليدخل من: ' . full_url('admin/login.php'));
        }
        redirect('admin/users.php');
    }
}
$perms = array_filter(explode(',', $f['permissions']));

admin_header($user ? 'تعديل مستخدم' : 'إضافة مستخدم', 'users');
?>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="panel pad narrow-panel stack" autocomplete="off">
  <?= csrf_field() ?>
  <div class="row-2">
    <label>الاسم الكامل<input name="name" required value="<?= e($f['name']) ?>"></label>
    <label>اسم المستخدم (للدخول)<input name="username" required dir="ltr" value="<?= e($f['username']) ?>"></label>
  </div>
  <div class="row-2">
    <label>البريد الإلكتروني (اختياري)<input type="email" name="email" dir="ltr" value="<?= e($f['email']) ?>"></label>
    <label><?= $user ? 'كلمة مرور جديدة (اتركها فارغة لعدم التغيير)' : 'كلمة المرور' ?><input type="password" name="password" dir="ltr" autocomplete="new-password" <?= $user ? '' : 'required' ?> minlength="8"></label>
  </div>

  <label>نبذة عن الكاتب (اختياري — تظهر أسفل مقالاته)<textarea name="bio" rows="2" maxlength="600"><?= e($f['bio'] ?? '') ?></textarea></label>

  <fieldset>
    <legend>الدور</legend>
    <label class="check"><input type="radio" name="role" value="staff"<?= $f['role'] !== 'admin' ? ' checked' : '' ?>> محرر — يملك الصلاحيات المحددة أدناه فقط</label>
    <label class="check"><input type="radio" name="role" value="admin"<?= $f['role'] === 'admin' ? ' checked' : '' ?>> مدير عام — كل الصلاحيات بما فيها إدارة المستخدمين والإعدادات</label>
  </fieldset>

  <fieldset id="perms-box">
    <legend>الصلاحيات (للمحرر)</legend>
    <?php foreach (PERMISSIONS as $key => $label): ?>
      <label class="check"><input type="checkbox" name="perms[]" value="<?= $key ?>"<?= in_array($key, $perms, true) ? ' checked' : '' ?>> <?= e($label) ?></label>
    <?php endforeach; ?>
  </fieldset>

  <label class="check"><input type="checkbox" name="is_active" value="1"<?= $f['is_active'] ? ' checked' : '' ?>> الحساب مفعّل</label>
  <div class="row-actions">
    <button class="btn btn-primary">حفظ</button>
    <a class="btn btn-ghost" href="<?= url('admin/users.php') ?>">إلغاء</a>
  </div>
</form>
<?php admin_footer(); ?>
