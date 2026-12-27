<?php
/** المستخدمون (الكتّاب والمحررون) */
$users = q_all("SELECT u.*, (SELECT COUNT(*) FROM posts p WHERE p.author_id = u.id) AS posts_count FROM users u ORDER BY u.is_admin DESC, u.is_active DESC, u.name");
admin_header('المستخدمون', 'users', '<a class="btn btn-primary" href="' . e(admin_url('user-edit')) . '">' . admin_icon('plus') . ' مستخدم جديد</a>');
?>
<p class="lead">أضف كتّاباً ومحررين وحدد ما يستطيع كل واحد فعله. كل مستخدم يدخل باسم مستخدم وكلمة مرور خاصة به.</p>
<div class="user-grid">
  <?php foreach ($users as $u): $perms = user_permissions($u); ?>
    <a class="user-card<?= $u['is_active'] ? '' : ' is-off' ?>" href="<?= e(admin_url('user-edit', ['id' => $u['id']])) ?>">
      <?= avatar_html($u['name'], $u['avatar'], 'avatar-lg') ?>
      <b><?= e($u['name']) ?></b>
      <small dir="ltr">@<?= e($u['username']) ?></small>
      <span class="role-line">
        <?php if ($u['is_admin']): ?><span class="badge badge-featured">المدير العام</span>
        <?php elseif (!$perms): ?><span class="badge badge-draft">بدون صلاحيات</span>
        <?php else: foreach (array_slice($perms, 0, 3) as $p): ?><span class="badge badge-draft"><?= e(PERMISSIONS[$p][0]) ?></span><?php endforeach; endif; ?>
        <?php if (!$u['is_active']): ?><span class="badge badge-rejected">موقوف</span><?php endif; ?>
      </span>
      <span class="user-meta"><?= e(ar_count((int) $u['posts_count'], W_POSTS)) ?> · <?= $u['last_login_at'] ? 'آخر دخول ' . e(time_ago($u['last_login_at'])) : 'لم يدخل بعد' ?></span>
    </a>
  <?php endforeach; ?>
</div>
<?php admin_footer();
