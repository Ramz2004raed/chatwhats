<?php
/**
 * Yatta Municipality – Authentication & Permission Helpers
 */

// ── Guards ────────────────────────────────────────────────────────────────────

function require_auth(): void
{
    if (!is_logged_in()) {
        flash_set('error', 'يجب تسجيل الدخول أولاً');
        redirect(ADMIN_URL . '/login.php');
    }
    $_SESSION['last_activity'] = time();
}

function require_role(string ...$roles): void
{
    require_auth();
    if (!in_array($_SESSION['admin_role'] ?? '', $roles, true)) {
        http_response_code(403);
        include ROOT_PATH . '/includes/tpl/403.php';
        exit;
    }
}

// ── Session Helpers ───────────────────────────────────────────────────────────

function is_logged_in(): bool
{
    if (empty($_SESSION['admin_id'])) return false;
    if (isset($_SESSION['last_activity'])
        && (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        session_destroy();
        return false;
    }
    return true;
}

function auth_user(): array
{
    return [
        'id'            => (int) ($_SESSION['admin_id']            ?? 0),
        'name'          =>       ($_SESSION['admin_name']          ?? ''),
        'username'      =>       ($_SESSION['admin_username']      ?? ''),
        'role'          =>       ($_SESSION['admin_role']          ?? ''),
        'department_id' => (int) ($_SESSION['admin_department_id'] ?? 0),
    ];
}

// ── Role Checks ───────────────────────────────────────────────────────────────

function is_superadmin(): bool
{
    return ($_SESSION['admin_role'] ?? '') === 'superadmin';
}

/** superadmin or admin — full system access (users, departments, settings) */
function is_admin_or_above(): bool
{
    return in_array($_SESSION['admin_role'] ?? '', ['superadmin', 'admin'], true);
}

/** Viewer — read-only, cannot create/edit/delete anything */
function is_viewer(): bool
{
    return ($_SESSION['admin_role'] ?? '') === 'viewer';
}

// ── Permission Helpers ────────────────────────────────────────────────────────

/**
 * Can see ALL complaints in the system.
 * Superadmin, admin, manager, viewer → true.
 * Employee → false (only sees own dept / assigned).
 */
function can_view_all_complaints(): bool
{
    return in_array(
        $_SESSION['admin_role'] ?? '',
        ['superadmin', 'admin', 'manager', 'viewer'],
        true
    );
}

/**
 * Can create, edit status/notes/assignment on complaints.
 * Superadmin, admin, manager → true.
 * Employee can only reply; viewer can do nothing.
 */
function can_manage_complaints(): bool
{
    return in_array(
        $_SESSION['admin_role'] ?? '',
        ['superadmin', 'admin', 'manager'],
        true
    );
}

/**
 * Can add a reply/comment to a complaint.
 * Everyone except viewer.
 */
function can_reply_complaint(): bool
{
    return !is_viewer();
}

/**
 * Can assign complaints to departments / employees.
 */
function can_assign_complaints(): bool
{
    return can_manage_complaints();
}

/**
 * Can manage users and departments.
 * Alias for is_admin_or_above().
 */
function can_manage_users(): bool
{
    return is_admin_or_above();
}

// ── Login / Logout ────────────────────────────────────────────────────────────

function attempt_login(string $username, string $password): bool
{
    $admin = Database::fetchOne(
        "SELECT * FROM admins WHERE username = ? AND is_active = 1 LIMIT 1",
        [trim($username)]
    );

    if (!$admin) return false;
    if (!password_verify($password, $admin['password'])) return false;

    session_regenerate_id(true);

    $_SESSION['admin_id']            = $admin['id'];
    $_SESSION['admin_name']          = $admin['name'];
    $_SESSION['admin_username']      = $admin['username'];
    $_SESSION['admin_role']          = $admin['role'];
    $_SESSION['admin_department_id'] = $admin['department_id'] ?? 0;
    $_SESSION['last_activity']       = time();

    Database::execute(
        "UPDATE admins SET last_login = NOW() WHERE id = ?",
        [$admin['id']]
    );

    log_activity('login', 'تسجيل دخول ناجح');
    return true;
}

function logout(): void
{
    log_activity('logout', 'تسجيل خروج');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    redirect(ADMIN_URL . '/login.php');
}
