<?php
/**
 * Company helper — resolve company for logged-in company user
 */
declare(strict_types=1);

function current_company(): ?array
{
    $user = current_user();
    if (!$user || $user['role'] !== 'company') {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM companies WHERE user_id = ? LIMIT 1');
    $stmt->execute([(int)$user['id']]);
    return $stmt->fetch() ?: null;
}

function require_company(): array
{
    require_role('company');
    $company = current_company();
    if (!$company) {
        flash('error', 'Company profile not found.');
        redirect('../index.php');
    }
    return $company;
}
