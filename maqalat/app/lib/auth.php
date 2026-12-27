<?php
/**
 * تسجيل الدخول والصلاحيات.
 * المدير (is_admin) يملك كل الصلاحيات، وباقي المستخدمين حسب ما يمنحه لهم.
 */

const PERMISSIONS = [
    'posts.write'    => ['رفع المقالات', 'يرفع مقالاته وتُرسل إلى المدير العام للموافقة قبل النشر'],
    'posts.publish'  => ['نشر مباشر', 'تُنشر مقالاته بدون انتظار الموافقة'],
    'posts.all'      => ['مراجعة كل المقالات', 'يوافق على مقالات الجميع ويرفضها ويعدّلها ويحذفها'],
    'categories'     => ['إدارة أقسام المقالات', 'إضافة الأقسام وتعديلها وحذفها'],
    'pages'          => ['صفحات المؤسسة', 'تعديل الامتيازات والشروط و«عن المؤسسة» والوثائق والشهادات'],
    'members.view'   => ['عرض طلبات الانتماء', 'يطّلع على الطلبات والمستمسكات والهويات'],
    'members.manage' => ['إدارة الأعضاء', 'قبول ورفض وتجديد وحذف العضويات وإدارة سجل الأعضاء'],
    'members.export' => ['تصدير Excel', 'تنزيل بيانات الأعضاء بملف Excel'],
];

/** صلاحيات تتضمن غيرها تلقائياً */
const PERMISSION_IMPLIES = [
    'posts.publish'  => ['posts.write'],
    'posts.all'      => ['posts.write', 'posts.publish'],
    'members.manage' => ['members.view'],
    'members.export' => ['members.view'],
];

/** قوالب جاهزة للصلاحيات في صفحة المستخدم */
const PERMISSION_PRESETS = [
    'ناشر مقالات (بموافقة)' => ['posts.write'],
    'ناشر موثوق'            => ['posts.write', 'posts.publish'],
    'محرر'                  => ['posts.all', 'categories'],
    'مسؤول العضويات'        => ['members.view', 'members.manage', 'members.export'],
];

function user_permissions(array $user): array
{
    $perms = array_filter(explode(',', (string) $user['permissions']));
    foreach ($perms as $p) {
        $perms = array_merge($perms, PERMISSION_IMPLIES[$p] ?? []);
    }
    return array_values(array_unique(array_intersect($perms, array_keys(PERMISSIONS))));
}

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $id = (int) ($_SESSION['uid'] ?? 0);
    if (!$id) {
        return $user = null;
    }
    $row = q_row('SELECT * FROM users WHERE id = ? AND is_active = 1', [$id]);
    if (!$row) {
        unset($_SESSION['uid']);
        return $user = null;
    }
    $row['perms'] = user_permissions($row);
    return $user = $row;
}

function is_admin(): bool
{
    return !empty(current_user()['is_admin']);
}

function can(string $perm): bool
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    if ($u['is_admin']) {
        return true;
    }
    return $perm !== 'admin' && in_array($perm, $u['perms'], true);
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect(admin_url('login'));
    }
    return $u;
}

/** يوقف الصفحة إن لم يملك المستخدم أياً من الصلاحيات المذكورة */
function require_perm(string ...$perms): array
{
    $u = require_login();
    foreach ($perms as $p) {
        if (can($p)) {
            return $u;
        }
    }
    abort(403, 'ليست لديك صلاحية للوصول إلى هذه الصفحة.');
}

function attempt_login(string $username, string $password): bool|string
{
    if (throttle_too_many('login', 6, 15)) {
        return 'محاولات كثيرة خاطئة. انتظر 15 دقيقة ثم حاول مرة أخرى.';
    }
    $user = q_row('SELECT * FROM users WHERE username = ?', [$username]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        throttle_hit('login');
        return false;
    }
    if (!$user['is_active']) {
        return 'هذا الحساب موقوف. تواصل مع مدير الموقع.';
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
    unset($_SESSION['_csrf']);
    q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
    throttle_clear('login');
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

function validate_password(string $pass): ?string
{
    if (mb_strlen($pass) < 8) {
        return 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.';
    }
    return null;
}
