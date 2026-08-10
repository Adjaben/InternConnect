<?php
/**
 * FYEI Super Admin Dashboard — Milestone 2 shell
 * Full cumulative charts / view-as completed in Milestone 5.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/fyei_dashboard.php';

require_super_admin();

if (!fyei_tables_ready()) {
    $pageTitle = 'FYEI Super Admin';
    $extraCss = ['fyei-dashboard.css'];
    require __DIR__ . '/../includes/header.php';
    echo '<div class="container py-4">';
    fyei_render_setup_notice();
    echo '</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$filters = fyei_dashboard_filters(true);
$kpis = fyei_kpi_counts($filters);
$workload = fyei_analyst_workload($filters);
$disb = fyei_disbursement_pipeline_count($filters);
$funds = fyei_fund_comparison($filters);
$listUrl = 'applications.php?' . http_build_query([
    'date_from' => $filters['date_from'],
    'date_to' => $filters['date_to'],
    'fund' => $filters['fund'],
]);

$pageTitle = 'FYEI Super Admin';
$extraCss = ['fyei-dashboard.css'];
require __DIR__ . '/../includes/header.php';
?>
<section class="fyei-shell py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h1 class="h3 fyei-page-title mb-1">Super Admin dashboard</h1>
                <p class="text-muted mb-0 small">Foundation shell — cumulative metrics (Milestone 2). Full funnel/rejection charts &amp; view-as in Milestone 5.</p>
            </div>
            <span class="badge text-bg-primary">Role code 1</span>
        </div>

        <?php fyei_render_filter_bar($filters); ?>
        <?php fyei_render_kpi_tiles($kpis, $listUrl); ?>

        <div class="row g-3 mt-1">
            <div class="col-lg-8">
                <div class="fyei-panel">
                    <div class="d-flex justify-content-between mb-3">
                        <h2 class="h6 mb-0">Analyst workload</h2>
                        <span class="small text-muted">SLA <?= (int)fyei_sla_days() ?> business days</span>
                    </div>
                    <?php if (!$workload): ?>
                        <div class="fyei-empty">No data for this selection yet</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead><tr><th>Analyst</th><th>Role</th><th>Open cases</th><th>Aging</th></tr></thead>
                                <tbody>
                                <?php foreach ($workload as $w): ?>
                                    <tr>
                                        <td><?= e($w['name']) ?></td>
                                        <td class="small"><?= e($w['role_label']) ?></td>
                                        <td><?= (int)$w['open_cases'] ?></td>
                                        <td>
                                            <?php if ($w['open_cases'] === 0): ?>
                                                <span class="text-muted small">—</span>
                                            <?php else: ?>
                                                <span class="fyei-aging <?= e($w['aging_level']) ?>">
                                                    <span class="fyei-aging-dot"></span>
                                                    <?= (int)$w['aged_cases'] ?> aged
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="fyei-panel mb-3">
                    <h2 class="h6">Disbursement pipeline</h2>
                    <div class="display-6 fw-bold text-primary"><?= (int)$disb ?></div>
                    <p class="small text-muted mb-0">Approved apps in pre/post disbursement</p>
                </div>
                <div class="fyei-panel">
                    <h2 class="h6 mb-3">Fund comparison</h2>
                    <?php foreach ($funds as $fund => $stats): ?>
                        <div class="mb-3 pb-2 border-bottom">
                            <div class="fw-semibold"><?= e($fund) ?></div>
                            <div class="small text-muted">
                                Volume <?= (int)$stats['volume'] ?> ·
                                Pass rate <?= e((string)$stats['pass_rate']) ?>% ·
                                Avg score <?= $stats['avg_score'] !== null ? e((string)$stats['avg_score']) : '—' ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
