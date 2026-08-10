<?php
/**
 * InternLink - Authentication Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/mail.php';

/**
 * Currently authenticated user (cached per request).
 */
function current_user(): ?array
{
    start_app_session();
    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }
    $cached = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT u.*, el.name AS education_level_name
         FROM users u
         LEFT JOIN education_levels el ON el.id = u.education_level_id
         WHERE u.id = ? AND u.is_active = 1 AND u.is_deleted = 0
         LIMIT 1'
    );
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;

    if (!$user) {
        logout_user();
    }

    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function user_role(): ?string
{
    $user = current_user();
    return $user['role'] ?? null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array(user_role(), $roles, true)) {
        flash('error', 'You do not have permission to access that page.');
        redirect('dashboard.php');
    }
}

/**
 * Register a new user.
 *
 * @return array{success:bool,errors:array,user_id?:int}
 */
function register_user(array $data): array
{
    $errors = [];

    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $confirm = $data['password_confirm'] ?? '';
    $first = trim($data['first_name'] ?? '');
    $last = trim($data['last_name'] ?? '');
    $role = $data['role'] ?? 'student';

    if (!in_array($role, ['student', 'company'], true)) {
        $role = 'student';
    }
    if ($first === '' || $last === '') {
        $errors[] = 'First and last name are required.';
    }
    if (!is_valid_email($email)) {
        $errors[] = 'A valid email address is required.';
    }
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = 'An account with this email already exists.';
    }

    if ($errors) {
        return ['success' => false, 'errors' => $errors];
    }

    $token = bin2hex(random_bytes(32));
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = db()->prepare(
        'INSERT INTO users (email, password_hash, role, first_name, last_name, email_verification_token)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$email, $hash, $role, $first, $last, $token]);
    $userId = (int)db()->lastInsertId();

    // Company shell record
    if ($role === 'company') {
        $companyName = trim($data['company_name'] ?? ($first . ' ' . $last . ' Company'));
        $slug = unique_slug('companies', slugify($companyName));
        $stmt = db()->prepare(
            'INSERT INTO companies (user_id, company_name, slug, email) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $companyName, $slug, $email]);
    }

    send_verification_email($email, $first, $token);
    notify_user($userId, 'Welcome to InternLink', 'Complete your profile to get better internship matches.', 'success', 'edit_profile.php');

    return ['success' => true, 'errors' => [], 'user_id' => $userId];
}

/**
 * Attempt login.
 */
function login_user(string $email, string $password, bool $remember = false): array
{
    $email = strtolower(trim($email));
    $stmt = db()->prepare(
        'SELECT * FROM users WHERE email = ? AND is_deleted = 0 LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'errors' => ['Invalid email or password.']];
    }
    if (!(int)$user['is_active']) {
        return ['success' => false, 'errors' => ['Your account has been deactivated.']];
    }

    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];

    $stmt = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
    $stmt->execute([(int)$user['id']]);

    // Persist session row
    $stmt = db()->prepare(
        'INSERT INTO sessions (id, user_id, ip_address, user_agent, last_activity)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE last_activity = VALUES(last_activity)'
    );
    $stmt->execute([
        session_id(),
        (int)$user['id'],
        $_SERVER['REMOTE_ADDR'] ?? null,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        time(),
    ]);

    return ['success' => true, 'errors' => [], 'user' => $user];
}

function logout_user(): void
{
    start_app_session();
    $sid = session_id();
    if ($sid) {
        $stmt = db()->prepare('DELETE FROM sessions WHERE id = ?');
        $stmt->execute([$sid]);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Request password reset.
 */
function request_password_reset(string $email): array
{
    $email = strtolower(trim($email));
    if (!is_valid_email($email)) {
        return ['success' => false, 'errors' => ['Enter a valid email address.']];
    }

    $stmt = db()->prepare('SELECT id, first_name, email FROM users WHERE email = ? AND is_deleted = 0 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Always return success message to avoid email enumeration
    if ($user) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + RESET_TOKEN_EXPIRY_HOURS * 3600);
        $stmt = db()->prepare(
            'INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)'
        );
        $stmt->execute([(int)$user['id'], $token, $expires]);
        send_password_reset_email($user['email'], $user['first_name'], $token);
    }

    return [
        'success' => true,
        'errors' => [],
        'message' => 'If that email exists, a reset link has been sent.',
    ];
}

/**
 * Reset password with token.
 */
function reset_password_with_token(string $token, string $password, string $confirm): array
{
    $errors = [];
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if ($errors) {
        return ['success' => false, 'errors' => $errors];
    }

    $stmt = db()->prepare(
        'SELECT * FROM password_reset_tokens
         WHERE token = ? AND used_at IS NULL AND expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['success' => false, 'errors' => ['Invalid or expired reset token.']];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([$hash, (int)$row['user_id']]);
    db()->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?')
        ->execute([(int)$row['id']]);

    return ['success' => true, 'errors' => []];
}

/**
 * Verify email token.
 */
function verify_email_token(string $token): bool
{
    $stmt = db()->prepare(
        'SELECT id FROM users WHERE email_verification_token = ? AND email_verified = 0 LIMIT 1'
    );
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if (!$user) {
        return false;
    }
    db()->prepare(
        'UPDATE users SET email_verified = 1, email_verification_token = NULL WHERE id = ?'
    )->execute([(int)$user['id']]);
    return true;
}

/**
 * Soft-delete account.
 */
function delete_account(int $userId, string $password): array
{
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'errors' => ['Incorrect password.']];
    }

    db()->prepare("UPDATE users SET is_deleted = 1, is_active = 0, email = CONCAT(email, '.deleted.', id) WHERE id = ?")
        ->execute([$userId]);
    logout_user();
    return ['success' => true, 'errors' => []];
}

/**
 * Post-login redirect by role.
 */
function dashboard_for_role(?string $role = null): string
{
    $role = $role ?? user_role();
    return match ($role) {
        'admin' => 'admin/admin_dashboard.php',
        'company' => 'company/company_dashboard.php',
        'super_admin' => 'fyei/super_admin_dashboard.php',
        'project_analyst' => 'fyei/project_analyst_dashboard.php',
        'credit_analyst' => 'fyei/credit_analyst_dashboard.php',
        default => 'dashboard.php',
    };
}
