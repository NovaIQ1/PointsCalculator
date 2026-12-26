<?php
/**
 * معالج التثبيت: ينشئ الجداول وحساب المدير العام. يعمل مرة واحدة فقط.
 */
define('IREA_INSTALLER', true);
require __DIR__ . '/includes/bootstrap.php';

if (is_file(STORAGE . '/installed.lock')) {
    exit('الموقع مثبّت مسبقاً. لإعادة التثبيت احذف الملف storage/installed.lock');
}

$errors = [];
$dbOk = false;
try {
    db()->query('SELECT 1');
    $dbOk = true;
} catch (Throwable $ex) {
    $errors[] = 'تعذّر الاتصال بقاعدة البيانات — تحقق من الإعدادات في config.php: ' . $ex->getMessage();
}

$checks = [
    'PHP 8.1 أو أحدث'           => version_compare(PHP_VERSION, '8.1', '>='),
    'إضافة PDO MySQL'           => extension_loaded('pdo_mysql'),
    'إضافة GD (لتوليد البطاقات)' => function_exists('imagettftext'),
    'إضافة mbstring'            => extension_loaded('mbstring'),
    'ZipArchive (لملفات Excel)'  => class_exists('ZipArchive'),
    'مجلد storage قابل للكتابة'  => is_writable(STORAGE),
    'مجلد uploads قابل للكتابة'  => is_writable(__DIR__ . '/uploads'),
];

if (is_post() && $dbOk) {
    csrf_check();
    $name = trim((string) ($_POST['name'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $email = trim((string) ($_POST['email'] ?? ''));
    if ($name === '' || !preg_match('/^[A-Za-z0-9_.\-]{3,60}$/', $username)) {
        $errors[] = 'اسم المستخدم يجب أن يكون 3 أحرف لاتينية على الأقل (حروف/أرقام/_ . -).';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.';
    }
    if (!$errors) {
        $sql = file_get_contents(__DIR__ . '/database.sql');
        foreach (array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', $sql)))) as $stmt) {
            db()->exec($stmt);
        }
        q("INSERT INTO users (name, username, email, password_hash, role, permissions) VALUES (?, ?, ?, ?, 'admin', '')",
            [$name, $username, $email ?: null, password_hash($password, PASSWORD_DEFAULT)]);
        if ($email) {
            set_setting('notify_email', $email);
        }
        file_put_contents(STORAGE . '/installed.lock', date('c'));
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) db()->lastInsertId() ?: (int) q('SELECT id FROM users WHERE username = ?', [$username])->fetchColumn();
        flash('success', 'تم التثبيت بنجاح! مرحباً بك في لوحة التحكم.');
        redirect('admin/index.php');
    }
}
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>تثبيت الموقع</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700;800&family=IBM+Plex+Sans+Arabic:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="auth-page">
<div class="auth-card wide">
  <img src="<?= asset('img/logo.svg') ?>" alt="" width="56">
  <h1>تثبيت موقع الجمعية</h1>
  <ul class="checks">
    <?php foreach ($checks as $label => $ok): ?>
      <li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗' ?> <?= e($label) ?></li>
    <?php endforeach; ?>
  </ul>
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <?php if ($dbOk): ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <h2>حساب المدير العام</h2>
    <label>الاسم<input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
    <label>اسم المستخدم (لاتيني)<input name="username" required dir="ltr" value="<?= e($_POST['username'] ?? 'admin') ?>"></label>
    <label>كلمة المرور<input type="password" name="password" required minlength="8" dir="ltr"></label>
    <label>البريد الإلكتروني (تصلك عليه البطاقات)<input type="email" name="email" dir="ltr" value="<?= e($_POST['email'] ?? '') ?>"></label>
    <button class="btn btn-primary btn-block">تثبيت</button>
  </form>
  <?php endif; ?>
</div>
</body>
</html>
