<?php
/** تسجيل الدخول */
if (current_user()) {
    redirect(admin_url());
}
$error = '';
$username = '';
if (is_post()) {
    csrf_verify();
    $username = trim((string) ($_POST['username'] ?? ''));
    $result = attempt_login($username, (string) ($_POST['password'] ?? ''));
    if ($result === true) {
        $to = (string) ($_SESSION['after_login'] ?? '');
        unset($_SESSION['after_login']);
        redirect(str_starts_with($to, base_path() . '/admin/') ? $to : admin_url());
    }
    $error = is_string($result) ? $result : 'اسم المستخدم أو كلمة المرور غير صحيحة.';
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>تسجيل الدخول — <?= e(site_name()) ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="auth">
  <main class="auth-wrap">
    <section class="auth-art" aria-hidden="true">
      <div class="auth-quote"><?= icon('quote') ?><p>الكتابة هي أن تُفكّر بصوتٍ مسموع على الورق.</p></div>
    </section>
    <section class="auth-panel">
      <a class="auth-brand" href="<?= e(url()) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="44" height="44"><b><?= e(site_name()) ?></b></a>
      <h1>دخول الكتّاب والإدارة</h1>
      <p class="muted">سجّل الدخول لكتابة المقالات وإدارة الموقع.</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <?= flashes_html() ?>
      <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <div class="field"><label for="username">اسم المستخدم</label><input id="username" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username" dir="ltr"></div>
        <div class="field"><label for="password">كلمة المرور</label><input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr"></div>
        <button class="btn btn-primary btn-block" type="submit">دخول</button>
      </form>
      <a class="back-link" href="<?= e(url()) ?>">→ العودة إلى الموقع</a>
    </section>
  </main>
</body>
</html>
