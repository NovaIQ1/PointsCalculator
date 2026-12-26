<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/_layout.php';
$me = require_perm('admin');

if (is_post() && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $id = (int) $_POST['id'];
    if ($id === (int) $me['id']) {
        flash('error', 'لا يمكنك حذف حسابك.');
    } else {
        q('DELETE FROM users WHERE id = ?', [$id]);
        flash('success', 'تم حذف المستخدم. مقالاته باقية بدون اسم كاتب.');
    }
    redirect('admin/users.php');
}

$users = q("SELECT u.*, (SELECT COUNT(*) FROM articles a WHERE a.author_id = u.id) AS articles FROM users u ORDER BY u.role = 'admin' DESC, u.name")->fetchAll();
admin_header('المستخدمون والصلاحيات', 'users');
?>
<div class="toolbar">
  <p class="hint">أضف أشخاصاً لينشروا المقالات أو يتابعوا طلبات العضوية، وحدّد صلاحيات كل شخص.</p>
  <div class="spacer"></div>
  <a class="btn btn-primary" href="<?= url('admin/user-edit.php') ?>">+ إضافة مستخدم</a>
</div>
<section class="panel">
  <table class="table">
    <thead><tr><th>الاسم</th><th>اسم المستخدم</th><th>الدور</th><th>الصلاحيات</th><th>المقالات</th><th>آخر دخول</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $usr): $perms = array_filter(explode(',', $usr['permissions'])); ?>
      <tr>
        <td class="strong"><?= e($usr['name']) ?></td>
        <td dir="ltr"><?= e($usr['username']) ?></td>
        <td><?= $usr['role'] === 'admin' ? '<span class="pill pill-green">مدير عام</span>' : '<span class="pill pill-gray">محرر</span>' ?></td>
        <td class="small"><?= $usr['role'] === 'admin' ? 'كل الصلاحيات' : (e(implode('، ', array_map(fn($p) => PERMISSIONS[$p] ?? $p, $perms))) ?: '<span class="muted">لا شيء</span>') ?></td>
        <td><?= (int) $usr['articles'] ?></td>
        <td><?= $usr['last_login_at'] ? e(ar_date($usr['last_login_at'], true)) : '<span class="muted">—</span>' ?></td>
        <td><?= $usr['is_active'] ? '<span class="pill pill-green">مفعّل</span>' : '<span class="pill pill-red">موقوف</span>' ?></td>
        <td class="actions">
          <a href="<?= url('admin/user-edit.php?id=' . $usr['id']) ?>">تعديل</a>
          <?php if ((int) $usr['id'] !== (int) $me['id']): ?>
          <form method="post" onsubmit="return confirm('حذف هذا المستخدم؟')"><?= csrf_field() ?>
            <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $usr['id'] ?>">
            <button class="link-btn danger">حذف</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php admin_footer(); ?>
