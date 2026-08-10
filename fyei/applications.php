<?php
/**
 * FYEI Applications list (drill-down from KPI tiles)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/fyei_dashboard.php';

require_login();
if (!is_fyei_staff()) {
    flash('error', 'FYEI staff access only.');
    redirect('dashboard.php');
}

if (!fyei_tables_ready()) {
    $pageTitle = 'FYEI Applications';
    $extraCss = ['fyei-dashboard.css'];
    require __DIR__ . '/../includes/header.php';
    echo '<div class="container py-4">';
    fyei_render_setup_notice();
    echo '</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$filters = fyei_dashboard_filters(fyei_role_code() === 1);
[$where, $params] = fyei_filter_sql($filters);

$user = current_user();
$code = fyei_role_code();
if (input_str('mine') === '1' || $code !== 1) {
    if ($code === 2) {
        $where .= ' AND a.project_analyst_id = ?';
        $params[] = (int)$user['id'];
    } elseif ($code === 3) {
        $where .= ' AND a.credit_analyst_id = ?';
        $params[] = (int)$user['id'];
    }
}

$sql = "SELECT a.*,
               pa.first_name AS pa_first, pa.last_name AS pa_last,
               ca.first_name AS ca_first, ca.last_name AS ca_last
        FROM fyei_applications a
        LEFT JOIN users pa ON pa.id = a.project_analyst_id
        LEFT JOIN users ca ON ca.id = a.credit_analyst_id
        WHERE $where
        ORDER BY a.applied_at DESC
        LIMIT 200";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'FYEI Applications';
$extraCss = ['fyei-dashboard.css'];
require __DIR__ . '/../includes/header.php';
?>
<section class="fyei-shell py-4">
    <div class="container">
        <div class="d-flex justify-content-between mb-3">
            <h1 class="h3 fyei-page-title mb-0">Applications</h1>
            <a href="<?= e(dashboard_for_role()) ?>" class="btn btn-sm btn-outline-secondary">Back to dashboard</a>
        </div>
        <?php fyei_render_filter_bar($filters); ?>
        <div class="fyei-panel">
            <?php if (!$rows): ?>
                <div class="fyei-empty">No applications found for this date range and fund.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                        <tr>
                            <th>Ref</th><th>Applicant</th><th>Business</th><th>Fund</th>
                            <th>Status</th><th>Score</th><th>PA</th><th>CA</th><th>Aging</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $r):
                            $aging = fyei_aging_flag($r['status_changed_at']);
                            ?>
                            <tr>
                                <td class="small"><?= e($r['reference_code']) ?></td>
                                <td><?= e($r['applicant_name']) ?></td>
                                <td><?= e($r['business_name']) ?></td>
                                <td><?= e($r['fund']) ?></td>
                                <td><span class="badge text-bg-light border"><?= e(fyei_status_label($r['application_status'])) ?></span></td>
                                <td><?= $r['evaluation_score'] !== null ? e((string)$r['evaluation_score']) : '—' ?></td>
                                <td class="small"><?= e(trim(($r['pa_first'] ?? '') . ' ' . ($r['pa_last'] ?? '')) ?: '—') ?></td>
                                <td class="small"><?= e(trim(($r['ca_first'] ?? '') . ' ' . ($r['ca_last'] ?? '')) ?: '—') ?></td>
                                <td>
                                    <span class="fyei-aging <?= e($aging['level']) ?>">
                                        <span class="fyei-aging-dot"></span><?= e($aging['label']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
