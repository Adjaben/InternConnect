<?php
/**
 * FYEI dashboard query layer + shared shell render helpers.
 * Milestone 2: foundation queries used by later role dashboards.
 */

declare(strict_types=1);

require_once __DIR__ . '/fyei_helpers.php';

/**
 * KPI counts for Super Admin (or global when unscoped).
 *
 * @return array<string,int>
 */
function fyei_kpi_counts(array $filters): array
{
    [$where, $params] = fyei_filter_sql($filters);
    $sql = "SELECT
        COUNT(*) AS total,
        SUM(application_status = 'started') AS started,
        SUM(stage2_submitted = 1) AS completed,
        SUM(application_status = 'under_review') AS under_review,
        SUM(application_status = 'under_assessment') AS under_assessment,
        SUM(is_disqualified = 4) AS approved,
        SUM(is_disqualified = 3) AS rejected
      FROM fyei_applications a
      WHERE $where";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch() ?: [];
    return [
        'total' => (int)($row['total'] ?? 0),
        'started' => (int)($row['started'] ?? 0),
        'completed' => (int)($row['completed'] ?? 0),
        'under_review' => (int)($row['under_review'] ?? 0),
        'under_assessment' => (int)($row['under_assessment'] ?? 0),
        'approved' => (int)($row['approved'] ?? 0),
        'rejected' => (int)($row['rejected'] ?? 0),
    ];
}

/**
 * Funnel stages for chart.
 *
 * @return list<array{stage:string,count:int}>
 */
function fyei_funnel_counts(array $filters): array
{
    [$where, $params] = fyei_filter_sql($filters);
    $sql = "SELECT
        COUNT(*) AS applied,
        SUM(otp_verified = 1) AS otp,
        SUM(stage1_passed = 1) AS stage1,
        SUM(stage2_submitted = 1) AS stage2,
        SUM(application_status IN ('under_review','under_assessment','approved','deferred') OR is_disqualified IN (1,2,4,5)) AS under_review_plus,
        SUM(is_disqualified = 4) AS approved
      FROM fyei_applications a
      WHERE $where";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $r = $stmt->fetch() ?: [];
    return [
        ['stage' => 'Apply', 'count' => (int)($r['applied'] ?? 0)],
        ['stage' => 'OTP', 'count' => (int)($r['otp'] ?? 0)],
        ['stage' => 'Stage 1 pass', 'count' => (int)($r['stage1'] ?? 0)],
        ['stage' => 'Stage 2 submit', 'count' => (int)($r['stage2'] ?? 0)],
        ['stage' => 'Under Review', 'count' => (int)($r['under_review_plus'] ?? 0)],
        ['stage' => 'Approved', 'count' => (int)($r['approved'] ?? 0)],
    ];
}

/**
 * Rejection breakdown.
 *
 * @return list<array{reason:string,label:string,count:int}>
 */
function fyei_rejection_breakdown(array $filters): array
{
    [$where, $params] = fyei_filter_sql($filters);
    $sql = "SELECT rejection_reason AS reason, COUNT(*) AS c
            FROM fyei_applications a
            WHERE $where AND is_disqualified = 3 AND rejection_reason <> 'none'
            GROUP BY rejection_reason";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $labels = [
        'age_fund_gate' => 'Age / fund gate',
        'stage1_business_criteria' => 'Stage 1 business criteria',
        'evaluation_score_below_45' => 'Evaluation score below 45',
        'credit_decline' => 'Credit decline',
    ];
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[] = [
            'reason' => $row['reason'],
            'label' => $labels[$row['reason']] ?? $row['reason'],
            'count' => (int)$row['c'],
        ];
    }
    return $out;
}

/**
 * Analyst workload rows.
 *
 * @return list<array>
 */
function fyei_analyst_workload(array $filters): array
{
    $sla = fyei_sla_days();
    $analysts = db()->query(
        "SELECT id, first_name, last_name, role FROM users
         WHERE role IN ('project_analyst','credit_analyst') AND is_active = 1 AND is_deleted = 0
         ORDER BY role, first_name"
    )->fetchAll();

    [$where, $params] = fyei_filter_sql($filters);
    $rows = [];
    foreach ($analysts as $an) {
        $col = $an['role'] === 'project_analyst' ? 'project_analyst_id' : 'credit_analyst_id';
        $sql = "SELECT id, status_changed_at, application_status
                FROM fyei_applications a
                WHERE $where AND a.{$col} = ?
                  AND a.is_disqualified NOT IN (3, 4)";
        $stmt = db()->prepare($sql);
        $stmt->execute([...$params, (int)$an['id']]);
        $cases = $stmt->fetchAll();
        $aged = 0;
        $maxLevel = 'none';
        foreach ($cases as $c) {
            $flag = fyei_aging_flag($c['status_changed_at'], $sla);
            if ($flag['level'] !== 'none') {
                $aged++;
                if ($flag['level'] === 'red' || ($flag['level'] === 'amber' && $maxLevel !== 'red')) {
                    $maxLevel = $flag['level'];
                }
            }
        }
        $rows[] = [
            'id' => (int)$an['id'],
            'name' => $an['first_name'] . ' ' . $an['last_name'],
            'role' => $an['role'],
            'role_label' => $an['role'] === 'project_analyst' ? 'Project Analyst' : 'Credit Analyst',
            'open_cases' => count($cases),
            'aged_cases' => $aged,
            'aging_level' => count($cases) === 0 ? 'none' : $maxLevel,
        ];
    }
    return $rows;
}

function fyei_disbursement_pipeline_count(array $filters): int
{
    [$where, $params] = fyei_filter_sql($filters);
    $sql = "SELECT COUNT(*) FROM fyei_applications a
            WHERE $where AND a.is_disqualified = 4
              AND (a.in_pre_disbursement = 1 OR a.in_post_disbursement = 1)";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

/**
 * @return array{FYEF:array,OCIF:array}
 */
function fyei_fund_comparison(array $filters): array
{
    $out = [];
    foreach (['FYEF', 'OCIF'] as $fund) {
        $f = $filters;
        $f['fund'] = $fund;
        [$where, $params] = fyei_filter_sql($f);
        $sql = "SELECT COUNT(*) AS volume,
                       SUM(is_disqualified = 4) AS approved,
                       AVG(evaluation_score) AS avg_score
                FROM fyei_applications a WHERE $where";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $r = $stmt->fetch() ?: [];
        $volume = (int)($r['volume'] ?? 0);
        $approved = (int)($r['approved'] ?? 0);
        $out[$fund] = [
            'volume' => $volume,
            'approved' => $approved,
            'pass_rate' => $volume > 0 ? round(($approved / $volume) * 100, 1) : 0.0,
            'avg_score' => $r['avg_score'] !== null ? round((float)$r['avg_score'], 1) : null,
        ];
    }
    return $out;
}

/**
 * Render shared FYEI dashboard chrome (filter bar).
 */
function fyei_render_filter_bar(array $filters, string $action = ''): void
{
    $action = $action !== '' ? $action : strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    ?>
    <form class="fyei-filter-bar" method="get" action="<?= e($action) ?>">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">From</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">To</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Fund</label>
                <select name="fund" class="form-select form-select-sm">
                    <?php foreach (['all' => 'All funds', 'FYEF' => 'FYEF', 'OCIF' => 'OCIF'] as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= $filters['fund'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <?php
                    $statuses = ['all' => 'All', 'started' => 'Started', 'under_review' => 'Under Review', 'under_assessment' => 'Under Assessment', 'approved' => 'Approved', 'rejected' => 'Rejected'];
                    foreach ($statuses as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= $filters['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary btn-sm w-100" type="submit">Apply filters</button>
            </div>
        </div>
    </form>
    <?php
}

/**
 * KPI tile row.
 *
 * @param array<string,int> $kpis
 */
function fyei_render_kpi_tiles(array $kpis, ?string $listBaseUrl = null): void
{
    $tiles = [
        'total' => 'Total Applications',
        'started' => 'Started',
        'completed' => 'Completed',
        'under_review' => 'Under Review',
        'under_assessment' => 'Under Assessment',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];
    echo '<div class="row g-3 fyei-kpi-row">';
    foreach ($tiles as $key => $label) {
        $val = (int)($kpis[$key] ?? 0);
        $statusParam = match ($key) {
            'total', 'completed' => 'all',
            default => $key,
        };
        $href = $listBaseUrl ? ($listBaseUrl . (str_contains($listBaseUrl, '?') ? '&' : '?') . 'status=' . urlencode($statusParam)) : null;
        echo '<div class="col-6 col-md-3 col-xl">';
        echo $href
            ? '<a class="fyei-kpi-tile text-decoration-none" href="' . e($href) . '">'
            : '<div class="fyei-kpi-tile">';
        echo '<div class="fyei-kpi-label">' . e($label) . '</div>';
        echo '<div class="fyei-kpi-value">' . $val . '</div>';
        echo $href ? '</a>' : '</div>';
        echo '</div>';
    }
    echo '</div>';
}

function fyei_render_setup_notice(): void
{
    echo '<div class="alert alert-warning">';
    echo '<strong>FYEI tables not found.</strong> Import <code>database/fyei_schema.sql</code> then <code>database/fyei_sample_data.sql</code>.';
    echo '</div>';
}
