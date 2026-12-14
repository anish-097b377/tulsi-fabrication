<?php
/**
 * Admin authentication and authorization middleware.
 * - password_hash / password_verify only
 * - session_regenerate_id on privilege change
 * - login rate limiting: N failures lock the account for M minutes
 * - require_login() guards every admin page; require_admin() also checks role
 */
declare(strict_types=1);

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $id = $_SESSION['admin_user_id'] ?? null;
        $user = $id ? db_one('SELECT id, name, email, role, must_change_password FROM users WHERE id = ?', [$id]) : null;
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/** Guard for all admin pages. Redirects visitors to the login screen. */
function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('admin/login.php');
    }
    // Session hijack mitigation: bind the session to a client signature
    $sig = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|tf-admin');
    if (($_SESSION['client_sig'] ?? '') !== $sig) {
        logout_admin();
        redirect('admin/login.php');
    }
}

/** Guard for pages only full admins may use. */
function require_admin(): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('You do not have permission to perform this action.');
    }
}

/** Force a password change on first login before any admin page. */
function enforce_password_change(): void
{
    $user = current_user();
    if ($user && !empty($user['must_change_password'])
        && !str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'change-password.php')
        && !str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'logout.php')) {
        redirect('admin/change-password.php');
    }
}

/**
 * Attempt a login. Returns [ok: bool, error: ?string].
 * Applies failed-attempt counting, constant-time verification and lockout.
 */
function attempt_login(string $email, string $password): array
{
    $email = strtolower(trim($email));
    if ($email === '' || $password === '') {
        return [false, 'Please enter your email and password.'];
    }

    $user = db_one('SELECT * FROM users WHERE email = ?', [$email]);
    $dummyHash = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'; // equalize timing

    if (!$user) {
        password_verify($password, $dummyHash);
        sleep(1); // failed-login delay
        return [false, 'Invalid email or password.'];
    }

    if ($user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
        $mins = (int)ceil((strtotime($user['locked_until']) - time()) / 60);
        return [false, "Account temporarily locked. Try again in {$mins} minute(s)."];
    }

    if (!password_verify($password, $user['password_hash'])) {
        $attempts = (int)$user['failed_attempts'] + 1;
        $lockedUntil = null;
        if ($attempts >= LOGIN_MAX_ATTEMPTS) {
            $lockedUntil = date('Y-m-d H:i:s', time() + LOGIN_LOCK_MINUTES * 60);
            $attempts = 0;
        }
        db()->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?')
            ->execute([$attempts, $lockedUntil, $user['id']]);
        sleep(1);
        $msg = $lockedUntil !== null
            ? 'Too many failed attempts. Account locked for ' . LOGIN_LOCK_MINUTES . ' minutes.'
            : 'Invalid email or password.';
        return [false, $msg];
    }

    // Success: reset counters, refresh session, rotate id against fixation
    db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?')
        ->execute([$user['id']]);

    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int)$user['id'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // fresh token post-authentication
    $_SESSION['client_sig'] = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|tf-admin');
    return [true, null];
}

/** Secure logout: clear data, destroy, expire cookie. */
function logout_admin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
