<?php
/**
 * FYEI authentication & role guards (PRD roles 1/2/3 mapped to string roles).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** PRD role code: 1=Super Admin, 2=Project Analyst, 3=Credit Analyst */
function fyei_role_code(?string $role = null): ?int
{
    $role = $role ?? user_role();
    return match ($role) {
        FYEI_ROLE_SUPER_ADMIN => 1,
        FYEI_ROLE_PROJECT_ANALYST => 2,
        FYEI_ROLE_CREDIT_ANALYST => 3,
        default => null,
    };
}

function is_fyei_staff(): bool
{
    return fyei_role_code() !== null;
}

function require_fyei_role(int ...$codes): void
{
    require_login();
    $code = fyei_role_code();
    if ($code === null || !in_array($code, $codes, true)) {
        flash('error', 'You do not have permission to access the FYEI dashboard.');
        redirect(dashboard_for_role());
    }
}

function require_super_admin(): void
{
    require_fyei_role(1);
}

/**
 * Optional Super Admin "view as" session (read-only analyst perspective).
 * Enforced at query level in dashboard helpers.
 */
function fyei_view_as_analyst_id(): ?int
{
    start_app_session();
    if (fyei_role_code() !== 1) {
        return null;
    }
    $id = isset($_SESSION['fyei_view_as_id']) ? (int)$_SESSION['fyei_view_as_id'] : 0;
    return $id > 0 ? $id : null;
}

function fyei_set_view_as(?int $analystId): void
{
    start_app_session();
    if ($analystId === null || $analystId <= 0) {
        unset($_SESSION['fyei_view_as_id'], $_SESSION['fyei_view_as_role']);
        return;
    }
    $stmt = db()->prepare(
        "SELECT id, role, first_name, last_name FROM users
         WHERE id = ? AND role IN ('project_analyst','credit_analyst') AND is_active = 1 AND is_deleted = 0
         LIMIT 1"
    );
    $stmt->execute([$analystId]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['fyei_view_as_id'], $_SESSION['fyei_view_as_role']);
        return;
    }
    $_SESSION['fyei_view_as_id'] = (int)$row['id'];
    $_SESSION['fyei_view_as_role'] = $row['role'];
}

function fyei_effective_analyst(): ?array
{
    $viewAs = fyei_view_as_analyst_id();
    if ($viewAs) {
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$viewAs]);
        return $stmt->fetch() ?: null;
    }
    $user = current_user();
    if ($user && in_array($user['role'], [FYEI_ROLE_PROJECT_ANALYST, FYEI_ROLE_CREDIT_ANALYST], true)) {
        return $user;
    }
    return null;
}
