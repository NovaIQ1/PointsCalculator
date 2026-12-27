<?php
/**
 * معالج التثبيت — يُشغَّل مرة واحدة فقط.
 * ينشئ الجداول وحساب المدير، ثم يُقفل نفسه (storage/installed.lock).
 */
declare(strict_types=1);
define('APP_INSTALLING', true);
require __DIR__ . '/app/bootstrap.php';

$locked = is_file(STORAGE . '/installed.lock');

$checks = [
    ['PHP 8.1 أو أحدث', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION],
    ['امتداد PDO MySQL', extension_loaded('pdo_mysql'), ''],
    ['امتداد GD مع FreeType (لإنشاء البطاقات)', extension_loaded('gd') && function_exists('imagettftext'), ''],
    ['امتداد mbstring', extension_loaded('mbstring'), ''],
    ['امتداد Zip (لملفات Excel)', class_exists('ZipArchive'), ''],
    ['امتداد DOM (لتنظيف المقالات)', class_exists('DOMDocument'), ''],
];
foreach (['storage', 'storage/photos', 'storage/cards', 'storage/docs', 'storage/templates', 'uploads'] as $dir) {
    $path = APP_ROOT . '/' . $dir;
    if (!is_dir($path)) {
        @mkdir($path, 0775, true);
    }
    $checks[] = ["مجلد {$dir} قابل للكتابة", is_dir($path) && is_writable($path), ''];
}
$dbError = '';
// إذا كانت قاعدة البيانات غير موجودة (كما في XAMPP أول مرة) نحاول إنشاءها تلقائياً.
// على الاستضافات التي تمنع ذلك يبقى الخطأ ويُطلب إنشاؤها من لوحة الاستضافة.
if (!$locked) {
    try {
        db();
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1049 || str_contains($e->getMessage(), '1049')) {
            try {
                $c = config('db');
                $root = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], (int) ($c['port'] ?? 3306)), $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $root->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $c['name']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            } catch (Throwable) {
                // لا صلاحية لإنشاء قواعد البيانات
            }
        }
    }
}
try {
    db()->query('SELECT 1');
    $checks[] = ['الاتصال بقاعدة البيانات', true, config('db.name')];
} catch (Throwable $e) {
    $dbError = $e->getMessage();
    $checks[] = ['الاتصال بقاعدة البيانات', false, 'عدّل بيانات قاعدة البيانات في config.php'];
}
$ready = !in_array(false, array_column($checks, 1), true);

$errors = [];
$in = ['site_name' => site_defaults()['site_name'], 'name' => '', 'username' => 'admin', 'email' => '', 'categories' => '1', 'samples' => ''];

if (!$locked && $ready && is_post()) {
    csrf_verify();
    $in = array_merge($in, array_map(fn($v) => is_string($v) ? trim($v) : '', array_intersect_key($_POST, $in)));
    $in['categories'] = !empty($_POST['categories']) ? '1' : '';
    $in['samples'] = !empty($_POST['samples']) ? '1' : '';
    $pass = (string) ($_POST['password'] ?? '');

    if ($in['site_name'] === '') {
        $errors['site_name'] = 'اكتب اسم المؤسسة.';
    }
    if ($in['name'] === '') {
        $errors['name'] = 'اكتب اسمك.';
    }
    if (!preg_match('/^[a-z0-9_.]{3,40}$/', strtolower($in['username']))) {
        $errors['username'] = '3–40 حرفاً إنجليزياً أو أرقام.';
    }
    if ($err = validate_password($pass)) {
        $errors['password'] = $err;
    } elseif ($pass !== ($_POST['password2'] ?? '')) {
        $errors['password2'] = 'تأكيد كلمة المرور غير مطابق.';
    }
    if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'البريد غير صحيح.';
    }

    if (!$errors) {
        $sql = (string) file_get_contents(APP_ROOT . '/database.sql');
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', preg_split('/;\s*$/m', $sql))) as $stmt) {
            db()->exec($stmt);
        }
        if ((int) q_value('SELECT COUNT(*) FROM users') > 0) {
            $errors['_'] = 'يوجد مستخدمون في قاعدة البيانات مسبقاً. استخدم قاعدة بيانات فارغة.';
        } else {
            q('INSERT INTO users (name, username, email, password_hash, is_admin, permissions) VALUES (?, ?, ?, ?, 1, ?)', [
                $in['name'], strtolower($in['username']), $in['email'], password_hash($pass, PASSWORD_DEFAULT), implode(',', array_keys(PERMISSIONS)),
            ]);
            $adminId = (int) db()->lastInsertId();
            seed_default_settings();
            set_setting('site_name', $in['site_name']);
            if ($in['email']) {
                set_setting('notify_email', $in['email']);
            }
            seed_default_pages();
            seed_default_documents();
            set_setting('schema_version', (string) SCHEMA_VERSION);
            if ($in['categories'] || $in['samples']) {
                $cats = [
                    ['أخبار ونشاطات', 'أخبار المؤسسة ونشاطاتها وفعالياتها في بغداد والمحافظات.', '#1F7A35'],
                    ['مقالات رأي', 'مقالات الأعضاء وآراؤهم في قضايا الشأن العام.', '#C8322E'],
                    ['صحافة وإعلام', 'قضايا المهنة وحقوق الصحفيين والتدريب الإعلامي.', '#0E3B22'],
                    ['ثقافة', 'أدب وشعر وفنون وأمسيات ثقافية.', '#B8913A'],
                ];
                foreach ($cats as $i => [$n, $d, $col]) {
                    q('INSERT INTO categories (name, slug, description, color, sort_order) VALUES (?, ?, ?, ?, ?)', [$n, slugify($n), $d, $col, $i + 1]);
                }
            }
            if ($in['samples']) {
                require APP_ROOT . '/tools/sample-posts.php';
                install_sample_posts($adminId);
            }
            file_put_contents(STORAGE . '/installed.lock', date('c'));
            session_regenerate_id(true);
            $_SESSION['uid'] = $adminId;
            flash('success', 'اكتمل التثبيت! أهلاً بك في لوحة التحكم.');
            redirect(admin_url());
        }
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>تثبيت الموقع</title>
<link href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="auth install">
<main class="install-wrap">
  <header class="install-head">
    <img src="<?= e(asset('img/logo-256.png')) ?>" alt="" width="84" height="84">
    <h1>تثبيت الموقع</h1>
    <p class="muted">خطوة واحدة: تُنشأ الجداول وصفحات المؤسسة (الامتيازات والشروط وعن المؤسسة) بنصوصها الكاملة وحساب المدير العام.</p>
  </header>

  <?php if ($locked): ?>
    <section class="panel form-panel">
      <div class="alert alert-info">الموقع مثبّت مسبقاً. لإعادة التثبيت احذف الملف <code dir="ltr">storage/installed.lock</code> واستخدم قاعدة بيانات فارغة.</div>
      <a class="btn btn-primary" href="<?= e(admin_url('login')) ?>">الذهاب لتسجيل الدخول</a>
    </section>
  <?php else: ?>
    <section class="panel form-panel">
      <h2 class="form-title">فحص الخادم</h2>
      <ul class="checks">
        <?php foreach ($checks as [$label, $ok, $note]): ?>
          <li class="<?= $ok ? 'ok' : 'bad' ?>"><span><?= $ok ? '✓' : '✗' ?></span><?= e($label) ?><?php if ($note): ?> <small dir="auto"><?= e($note) ?></small><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($dbError): ?><div class="alert alert-error" dir="ltr" style="text-align:left"><?= e($dbError) ?></div><?php endif; ?>
    </section>

    <?php if ($ready): ?>
    <form method="post" class="panel form-panel">
      <?= csrf_field() ?>
      <?php if (!empty($errors['_'])): ?><div class="alert alert-error"><?= e($errors['_']) ?></div><?php endif; ?>
      <h2 class="form-title">المؤسسة وحساب المدير العام</h2>
      <div class="field-grid">
        <?php
        $fields = [
            ['site_name', 'اسم المؤسسة', 'text', ''],
            ['name', 'اسمك', 'text', ''],
            ['username', 'اسم المستخدم للدخول', 'text', 'ltr'],
            ['email', 'بريدك (تصله هويات المتقدمين الجدد)', 'email', 'ltr'],
            ['password', 'كلمة المرور (8 أحرف على الأقل)', 'password', 'ltr'],
            ['password2', 'تأكيد كلمة المرور', 'password', 'ltr'],
        ];
        foreach ($fields as [$k, $label, $type, $dir]): ?>
          <div class="field<?= isset($errors[$k]) ? ' has-error' : '' ?>">
            <label for="i-<?= $k ?>"><?= e($label) ?></label>
            <input id="i-<?= $k ?>" type="<?= $type ?>" name="<?= $k ?>" value="<?= $type === 'password' ? '' : e($in[$k] ?? '') ?>" <?= $dir ? 'dir="ltr"' : '' ?> <?= $k === 'email' ? '' : 'required' ?>>
            <?php if (isset($errors[$k])): ?><p class="field-error"><?= e($errors[$k]) ?></p><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <label class="check check-card"><input type="checkbox" name="categories" value="1" <?= $in['categories'] ? 'checked' : '' ?>><span><b>إضافة أقسام جاهزة للمقالات</b><small>أخبار ونشاطات، مقالات رأي، صحافة وإعلام، ثقافة — تقدر تعدّلها لاحقاً.</small></span></label>
      <label class="check check-card"><input type="checkbox" name="samples" value="1" <?= $in['samples'] ? 'checked' : '' ?>><span><b>إضافة مقالات تجريبية</b><small>لتشاهد شكل الموقع مباشرة. احذفها قبل الإطلاق.</small></span></label>
      <div class="form-actions"><button class="btn btn-primary btn-lg" type="submit">تثبيت الموقع</button></div>
    </form>
    <?php else: ?>
      <div class="alert alert-warning">أصلح العناصر المؤشرة بـ ✗ ثم أعد تحميل الصفحة.</div>
    <?php endif; ?>
  <?php endif; ?>
</main>
</body>
</html>
