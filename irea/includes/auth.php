<?php

/** الصلاحيات التي يمكن منحها للمستخدمين (المدير العام يملكها كلها تلقائياً) */
const PERMISSIONS = [
    'articles'         => 'كتابة المقالات (تُحفظ للمراجعة)',
    'articles_publish' => 'نشر المقالات وتعديل مقالات الآخرين',
    'members'          => 'عرض طلبات العضوية والبطاقات',
    'members_manage'   => 'قبول/رفض/حذف طلبات العضوية',
    'export'           => 'تصدير الأعضاء إلى Excel',
];

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MIN = 15;

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $id = $_SESSION['uid'] ?? null;
    if (!$id) {
        return $user = null;
    }
    $row = q('SELECT * FROM users WHERE id = ? AND is_active = 1', [$id])->fetch();
    if (!$row) {
        unset($_SESSION['uid']);
        return $user = null;
    }
    $row['perms'] = array_filter(explode(',', $row['permissions']));
    return $user = $row;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function can(string $perm): bool
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    if ($u['role'] === 'admin') {
        return true;
    }
    // من يملك صلاحية النشر أو الإدارة يملك ضمنياً الصلاحية الأساسية
    $implied = ['articles' => ['articles_publish'], 'members' => ['members_manage', 'export']];
    if (in_array($perm, $u['perms'], true)) {
        return true;
    }
    foreach ($implied[$perm] ?? [] as $p) {
        if (in_array($p, $u['perms'], true)) {
            return true;
        }
    }
    return false;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('admin/login.php');
    }
    return $u;
}

function require_perm(string $perm): array
{
    $u = require_login();
    if ($perm === 'admin' ? !is_admin() : !can($perm)) {
        http_response_code(403);
        flash('error', 'ليست لديك صلاحية للوصول إلى هذه الصفحة.');
        redirect('admin/index.php');
    }
    return $u;
}

function login_locked(): bool
{
    $n = (int) q(
        'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MIN . ' MINUTE)',
        [client_ip()]
    )->fetchColumn();
    return $n >= LOGIN_MAX_ATTEMPTS;
}

function attempt_login(string $username, string $password): bool
{
    $row = q('SELECT * FROM users WHERE username = ? AND is_active = 1', [$username])->fetch();
    if (!$row || !password_verify($password, $row['password_hash'])) {
        q('INSERT INTO login_attempts (ip, username) VALUES (?, ?)', [client_ip(), mb_substr($username, 0, 60)]);
        return false;
    }
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $row['id'];
    q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$row['id']]);
    q('DELETE FROM login_attempts WHERE ip = ?', [client_ip()]);
    return true;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
