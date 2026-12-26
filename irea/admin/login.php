<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user()) {
    redirect('admin/index.php');
}

$error = null;
if (is_post()) {
    csrf_check();
    if (login_locked()) {
        $error = 'محاولات دخول كثيرة. يرجى الانتظار ' . LOGIN_WINDOW_MIN . ' دقيقة ثم المحاولة مجدداً.';
    } elseif (attempt_login(trim((string) ($_POST['username'] ?? '')), (string) ($_POST['password'] ?? ''))) {
        $to = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        // نسمح فقط بالعودة لصفحات داخل لوحة التحكم
        if (is_string($to) && str_starts_with($to, base_url() . '/admin/') && !str_contains($to, '//')) {
            header('Location: ' . $to);
            exit;
        }
        redirect('admin/index.php');
    } else {
        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
    }
}
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>تسجيل الدخول | <?= e(site_name()) ?></title>
<link rel="icon" href="<?= asset('img/logo.svg') ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700;800&family=IBM+Plex+Sans+Arabic:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="auth-page">
<form class="auth-card" method="post">
  <img src="<?= asset('img/logo.svg') ?>" alt="" width="60" height="60">
  <h1>لوحة التحكم</h1>
  <p class="muted"><?= e(site_name()) ?></p>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>اسم المستخدم<input name="username" required autofocus autocomplete="username" dir="ltr" value="<?= e($_POST['username'] ?? '') ?>"></label>
  <label>كلمة المرور<input type="password" name="password" required autocomplete="current-password" dir="ltr"></label>
  <button class="btn btn-primary btn-block">دخول</button>
  <a class="back" href="<?= url('index.php') ?>">← العودة إلى الموقع</a>
</form>
</body>
</html>
