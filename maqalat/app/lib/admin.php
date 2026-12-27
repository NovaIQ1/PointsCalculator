<?php
/**
 * قالب لوحة التحكم.
 */

function admin_menu(): array
{
    $pendingPosts = can('posts.all') ? (int) q_value("SELECT COUNT(*) FROM posts WHERE status = 'pending'") : 0;
    $pendingMembers = can('members.view') ? (int) q_value("SELECT COUNT(*) FROM members WHERE status = 'pending'") : 0;
    return [
        ['dashboard', 'الرئيسية', 'grid', null, 0],
        ['posts', 'المقالات', 'pen', 'posts.write', $pendingPosts],
        ['categories', 'أقسام المقالات', 'list', 'categories', 0],
        ['members', 'طلبات الانتماء', 'users', 'members.view', $pendingMembers],
        ['registry', 'سجل الأعضاء', 'id', 'members.manage', 0],
        ['export', 'تصدير Excel', 'download', 'members.export', 0],
        ['pages', 'صفحات المؤسسة', 'file', 'pages', 0],
        ['documents', 'الوثائق والشهادات', 'award', 'pages', 0],
        ['card', 'قالب الهوية', 'card', 'admin', 0],
        ['users', 'المستخدمون', 'shield', 'admin', 0],
        ['settings', 'الإعدادات', 'gear', 'admin', 0],
    ];
}

function admin_icon(string $name): string
{
    $extra = [
        'grid' => '<rect x="3" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
        'logout' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
    ];
    if (isset($extra[$name])) {
        return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $extra[$name] . '</svg>';
    }
    return icon($name);
}

function admin_header(string $title, string $active = '', string $actions = ''): void
{
    $u = current_user();
    $page = $active ?: ($_GET['p'] ?? 'dashboard');
    ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> — لوحة التحكم — <?= e(site_name()) ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.png')) ?>" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&family=Readex+Pro:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin">
<a class="skip-link" href="#content">تخطَّ إلى المحتوى</a>
<aside class="sidebar" id="sidebar">
  <a class="side-brand" href="<?= e(admin_url()) ?>"><img src="<?= e(asset('img/logo-96.png')) ?>" alt="" width="38" height="38"><span><b><?= e(site_name()) ?></b><small>لوحة التحكم</small></span></a>
  <nav class="side-nav" aria-label="قائمة لوحة التحكم">
    <?php foreach (admin_menu() as [$key, $label, $ico, $perm, $badge]): if ($perm && !can($perm)) continue; ?>
      <a href="<?= e(admin_url($key)) ?>" class="<?= $page === $key || ($key === 'posts' && $page === 'post-edit') || ($key === 'members' && $page === 'member') || ($key === 'registry' && $page === 'import') || ($key === 'users' && $page === 'user-edit') ? 'is-active' : '' ?>">
        <?= admin_icon($ico) ?><span><?= e($label) ?></span><?php if ($badge): ?><em class="badge-count"><?= $badge ?></em><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a class="side-user" href="<?= e(admin_url('profile')) ?>"><?= avatar_html($u['name'], $u['avatar'], 'avatar-sm') ?><span><b><?= e($u['name']) ?></b><small><?= $u['is_admin'] ? 'المدير العام' : 'حسابي' ?></small></span></a>
    <div class="side-links">
      <a href="<?= e(url()) ?>" target="_blank"><?= admin_icon('external') ?> عرض الموقع</a>
      <form method="post" action="<?= e(admin_url('logout')) ?>"><?= csrf_field() ?><button type="submit"><?= admin_icon('logout') ?> خروج</button></form>
    </div>
  </div>
</aside>
<div class="side-backdrop" data-side-close></div>
<div class="main">
  <header class="topbar">
    <button class="icon-btn side-toggle" type="button" data-side-open aria-label="القائمة"><?= icon('menu') ?></button>
    <h1 class="page-title"><?= e($title) ?></h1>
    <div class="topbar-actions"><?= $actions ?></div>
  </header>
  <main class="content" id="content">
    <?= flashes_html() ?>
<?php
}

function admin_footer(): void
{
    ?>
  </main>
</div>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
<?php
}

/** حقل اختيار ملف بنصوص عربية بدل نص المتصفح */
function file_pick(string $name, string $accept, string $id = '', bool $required = false): string
{
    return '<label class="file-pick"><input type="file" class="sr-only" data-file-pick name="' . e($name) . '" accept="' . e($accept) . '"'
        . ($id !== '' ? ' id="' . e($id) . '"' : '') . ($required ? ' required' : '') . '>'
        . '<span class="btn btn-sm">' . icon('upload', 'icon-sm') . ' اختيار ملف</span>'
        . '<span class="file-pick-name" data-file-name>لم يُختر ملف بعد</span></label>';
}

function status_badge(array $p): string
{
    [$label, $cls] = post_status($p);
    return '<span class="badge badge-' . $cls . '">' . e($label) . '</span>';
}

function member_badge(string $status): string
{
    $map = ['pending' => ['قيد المراجعة', 'pending'], 'approved' => ['مقبول', 'published'], 'rejected' => ['مرفوض', 'rejected']];
    [$label, $cls] = $map[$status] ?? [$status, 'draft'];
    return '<span class="badge badge-' . $cls . '">' . e($label) . '</span>';
}
