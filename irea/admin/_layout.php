<?php

function admin_header(string $title, string $active = ''): void
{
    $u = current_user();
    $pending = can('members') ? (int) q("SELECT COUNT(*) FROM members WHERE status = 'pending'")->fetchColumn() : 0;
    $review = can('articles_publish') ? (int) q("SELECT COUNT(*) FROM articles WHERE status = 'pending'")->fetchColumn() : 0;
    $items = [
        ['index.php', 'dashboard', 'لوحة المعلومات', '◧', true, 0],
        ['articles.php', 'articles', 'المقالات', '✎', can('articles'), $review],
        ['members.php', 'members', 'طلبات العضوية', '◉', can('members'), $pending],
        ['export.php', 'export', 'تصدير Excel', '⇩', can('export'), 0],
        ['users.php', 'users', 'المستخدمون والصلاحيات', '♙', is_admin(), 0],
        ['settings.php', 'settings', 'إعدادات الموقع', '⚙', is_admin(), 0],
        ['card-settings.php', 'card', 'قالب البطاقة', '▭', is_admin(), 0],
        ['profile.php', 'profile', 'حسابي', '☺', true, 0],
    ];
    ?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> | لوحة التحكم</title>
<link rel="icon" href="<?= asset('img/logo.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=Noto+Naskh+Arabic:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin">
<aside class="sidebar" id="sidebar">
  <a class="side-brand" href="<?= url('admin/index.php') ?>">
    <img src="<?= asset('img/logo.svg') ?>" alt="" width="38" height="38">
    <span>لوحة التحكم<small><?= e(site_name()) ?></small></span>
  </a>
  <nav class="side-nav">
    <?php foreach ($items as [$href, $key, $label, $icon, $show, $badge]): if (!$show) continue; ?>
      <a href="<?= url('admin/' . $href) ?>" class="<?= $active === $key ? 'active' : '' ?>">
        <i aria-hidden="true"><?= $icon ?></i><span><?= e($label) ?></span>
        <?php if ($badge): ?><b class="badge"><?= $badge ?></b><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a href="<?= url('index.php') ?>" target="_blank">↗ عرض الموقع</a>
    <form method="post" action="<?= url('admin/logout.php') ?>"><?= csrf_field() ?><button class="link-btn">⎋ تسجيل الخروج</button></form>
  </div>
</aside>
<div class="main">
  <header class="topbar">
    <button class="menu-btn" onclick="document.body.classList.toggle('side-open')" aria-label="القائمة">☰</button>
    <h1><?= e($title) ?></h1>
    <div class="who"><span class="avatar"><?= e(mb_substr($u['name'], 0, 1)) ?></span><span><?= e($u['name']) ?><small><?= $u['role'] === 'admin' ? 'مدير عام' : 'محرر' ?></small></span></div>
  </header>
  <div class="content">
    <?= render_flashes() ?>
<?php
}

function admin_footer(array $scripts = []): void
{
    ?>
  </div>
</div>
<script src="<?= asset('js/admin.js') ?>" defer></script>
<?php foreach ($scripts as $s): ?><script src="<?= asset('js/' . $s) ?>" defer></script><?php endforeach; ?>
</body>
</html>
<?php
}

function status_badge(string $status): string
{
    $map = [
        'draft' => ['مسودة', 'gray'], 'pending' => ['بانتظار المراجعة', 'amber'], 'published' => ['منشور', 'green'],
        'approved' => ['مقبول', 'green'], 'rejected' => ['مرفوض', 'red'],
    ];
    [$label, $color] = $map[$status] ?? [$status, 'gray'];
    return '<span class="pill pill-' . $color . '">' . e($label) . '</span>';
}

function member_status_badge(string $status): string
{
    $map = ['pending' => ['جديد', 'amber'], 'approved' => ['مقبول', 'green'], 'rejected' => ['مرفوض', 'red']];
    [$label, $color] = $map[$status] ?? [$status, 'gray'];
    return '<span class="pill pill-' . $color . '">' . e($label) . '</span>';
}
