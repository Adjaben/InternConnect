<?php
/**
 * InternLink - Reusable Helper Functions
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Start a secure session if not already started.
 */
function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }

    session_name(SESSION_NAME);
    session_start();

    // Idle timeout
    if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > SESSION_LIFETIME) {
        session_unset();
        session_destroy();
        session_start();
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Escape output for XSS protection.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or return CSRF token.
 */
function csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . e(csrf_token()) . '">';
}

/**
 * Validate CSRF token from POST.
 */
function verify_csrf(?string $token = null): bool
{
    start_app_session();
    $token = $token ?? ($_POST[CSRF_TOKEN_NAME] ?? '');
    return is_string($token)
        && isset($_SESSION[CSRF_TOKEN_NAME])
        && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Require valid CSRF or abort.
 */
function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        flash('error', 'Invalid security token. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

/**
 * Flash message helpers.
 */
function flash(string $type, string $message): void
{
    start_app_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    start_app_session();
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * Redirect helper.
 */
function redirect(string $path): void
{
    if (!preg_match('#^https?://#i', $path)) {
        $path = rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
    }
    header('Location: ' . $path);
    exit;
}

/**
 * Generate URL-friendly slug.
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . time();
}

/**
 * Ensure unique slug in a table.
 */
function unique_slug(string $table, string $slug, ?int $excludeId = null): string
{
    $base = $slug;
    $i = 1;
    while (true) {
        $sql = "SELECT id FROM {$table} WHERE slug = ?";
        $params = [$slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $i;
        $i++;
    }
}

/**
 * Upload a file with validation. Returns relative path or null.
 */
function upload_file(array $file, string $subdir, array $allowedMimes, int $maxSize): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed.');
    }
    if (($file['size'] ?? 0) > $maxSize) {
        throw new RuntimeException('File is too large.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMimes, true)) {
        throw new RuntimeException('Invalid file type.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $safeExt = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'bin';
    $filename = bin2hex(random_bytes(16)) . '.' . $safeExt;
    $dir = UPLOAD_PATH . '/' . trim($subdir, '/');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $dest = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save uploaded file.');
    }

    return 'uploads/' . trim($subdir, '/') . '/' . $filename;
}

/**
 * Format money.
 */
function format_money(?float $amount, string $currency = 'USD'): string
{
    if ($amount === null) {
        return 'N/A';
    }
    return $currency . ' ' . number_format($amount, 2);
}

/**
 * Relative time helper.
 */
function time_ago(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return (int)floor($diff / 60) . ' min ago';
    if ($diff < 86400) return (int)floor($diff / 3600) . ' hrs ago';
    if ($diff < 604800) return (int)floor($diff / 86400) . ' days ago';
    return date('M j, Y', $ts);
}

/**
 * Acceptance probability label.
 */
function acceptance_label(?float $probability): array
{
    $p = $probability ?? 0;
    if ($p >= 70) return ['Very High', 'success'];
    if ($p >= 50) return ['High', 'primary'];
    if ($p >= 35) return ['Medium', 'info'];
    if ($p >= 20) return ['Low', 'warning'];
    return ['Very Low', 'danger'];
}

/**
 * Paginate helper.
 */
function paginate(int $total, int $page, int $perPage = 10): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    return [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'pages' => $pages,
        'offset' => ($page - 1) * $perPage,
    ];
}

/**
 * Get unread notification count for a user.
 */
function unread_notification_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Create a notification.
 */
function notify_user(int $userId, string $title, string $message, string $type = 'info', ?string $link = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

/**
 * Current request method check.
 */
function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Sanitize string input.
 */
function input(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function input_str(string $key, string $default = ''): string
{
    $val = input($key, $default);
    return is_string($val) ? trim($val) : $default;
}

/**
 * Validate email format.
 */
function is_valid_email(string $email): bool
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Asset URL helper.
 */
function asset(string $path): string
{
    return rtrim(ASSETS_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Public upload URL.
 */
function upload_url(?string $path): string
{
    if (!$path) {
        return asset('images/placeholder-avatar.svg');
    }
    return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
}
