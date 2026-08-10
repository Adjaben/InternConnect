<?php
/**
 * FYEI shared helpers — settings, status labels, filters, aging.
 */

declare(strict_types=1);

require_once __DIR__ . '/fyei_auth.php';
require_once __DIR__ . '/db.php';

function fyei_setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT setting_key, setting_value FROM fyei_settings')->fetchAll() as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            return $default;
        }
    }
    return $cache[$key] ?? $default;
}

function fyei_sla_days(): int
{
    $v = (int)(fyei_setting('sla_aging_days', (string)FYEI_SLA_AGING_DAYS_DEFAULT) ?? FYEI_SLA_AGING_DAYS_DEFAULT);
    return $v > 0 ? $v : FYEI_SLA_AGING_DAYS_DEFAULT;
}

/**
 * Business-day aging flag: none | amber | red
 * amber >= sla, red >= sla * 1.5
 */
function fyei_aging_flag(?string $statusChangedAt, ?int $slaDays = null): array
{
    if (!$statusChangedAt) {
        return ['level' => 'none', 'days' => 0, 'label' => ''];
    }
    $sla = $slaDays ?? fyei_sla_days();
    $days = fyei_business_days_between($statusChangedAt, date('Y-m-d H:i:s'));
    if ($days >= (int)ceil($sla * 1.5)) {
        return ['level' => 'red', 'days' => $days, 'label' => $days . 'd'];
    }
    if ($days >= $sla) {
        return ['level' => 'amber', 'days' => $days, 'label' => $days . 'd'];
    }
    return ['level' => 'none', 'days' => $days, 'label' => $days . 'd'];
}

function fyei_business_days_between(string $from, string $to): int
{
    $startStr = substr($from, 0, 10);
    $endStr = substr($to, 0, 10);
    if ($startStr === $endStr) {
        return 0;
    }
    $a = new DateTime($startStr);
    $b = new DateTime($endStr);
    if ($b < $a) {
        return 0;
    }
    $count = 0;
    while ($a < $b) {
        $a->modify('+1 day');
        if ((int)$a->format('N') < 6) {
            $count++;
        }
    }
    return $count;
}

function fyei_status_label(string $status): string
{
    return match ($status) {
        'started' => 'Started',
        'stage1_passed' => 'Stage 1 Passed',
        'under_review' => 'Under Review',
        'under_assessment' => 'Under Assessment',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'deferred' => 'Deferred',
        'completed' => 'Completed',
        default => ucwords(str_replace('_', ' ', $status)),
    };
}

/**
 * Parse dashboard filters from request; persist in session for Super Admin.
 *
 * @return array{date_from:string,date_to:string,fund:string,status:string}
 */
function fyei_dashboard_filters(bool $persist = false): array
{
    start_app_session();
    $defaults = [
        'date_from' => date('Y-m-01'),
        'date_to' => date('Y-m-d'),
        'fund' => 'all',
        'status' => 'all',
    ];

    if ($persist && fyei_role_code() === 1 && empty($_GET['date_from']) && !empty($_SESSION['fyei_filters'])) {
        return array_merge($defaults, $_SESSION['fyei_filters']);
    }

    $filters = [
        'date_from' => input_str('date_from', $defaults['date_from']),
        'date_to' => input_str('date_to', $defaults['date_to']),
        'fund' => input_str('fund', $defaults['fund']),
        'status' => input_str('status', $defaults['status']),
    ];

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])) {
        $filters['date_from'] = $defaults['date_from'];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to'])) {
        $filters['date_to'] = $defaults['date_to'];
    }
    if (!in_array($filters['fund'], ['all', 'FYEF', 'OCIF'], true)) {
        $filters['fund'] = 'all';
    }

    if ($persist && fyei_role_code() === 1) {
        $_SESSION['fyei_filters'] = $filters;
    }

    return $filters;
}

/**
 * SQL fragments for common FYEI application filters.
 *
 * @return array{0:string,1:array}
 */
function fyei_filter_sql(array $filters, string $alias = 'a'): array
{
    $where = ["DATE({$alias}.applied_at) BETWEEN ? AND ?"];
    $params = [$filters['date_from'], $filters['date_to']];
    if (($filters['fund'] ?? 'all') !== 'all') {
        $where[] = "{$alias}.fund = ?";
        $params[] = $filters['fund'];
    }
    if (($filters['status'] ?? 'all') !== 'all' && $filters['status'] !== '') {
        $where[] = "{$alias}.application_status = ?";
        $params[] = $filters['status'];
    }
    return [implode(' AND ', $where), $params];
}

function fyei_tables_ready(): bool
{
    try {
        db()->query('SELECT 1 FROM fyei_applications LIMIT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}
