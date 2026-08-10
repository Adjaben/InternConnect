<?php
/**
 * FYEI Credit Analyst Dashboard — Milestone 2 shell
 * Full decision throughput / interviews in Milestone 4.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/fyei_dashboard.php';

require_fyei_role(3);

if (!fyei_tables_ready()) {
    $pageTitle = 'Credit Analyst';
    $extraCss = ['fyei-dashboard.css'];
    require __DIR__ . '/../includes/header.php';
    echo '<div class="container py-4">';
    fyei_render_setup_notice();
    echo '</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$user = current_user();
$filters = fyei_dashboard_filters(false);
[$where, $params] = fyei_filter_sql($filters);
$sql = "SELECT COUNT(*) FROM fyei_applications a WHERE $where AND a.credit_analyst_id = ?";
$stmt = db()->prepare($sql);
$stmt->execute([...$params, (int)$user['id']]);
$assigned = (int)$stmt->fetchColumn();

$pageTitle = 'Credit Analyst';
$extraCss = ['fyei-dashboard.css'];
require __DIR__ . '/../includes/header.php';
?>
<section class="fyei-shell py-4">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="h3 fyei-page-title mb-1">Credit Analyst dashboard</h1>
                <p class="text-muted small mb-0">Hello, <?= e($user['first_name']) ?>. Shell ready — full widgets in Milestone 4.</p>
            </div>
            <span class="badge text-bg-warning text-dark">Role code 3</span>
        </div>
        <?php fyei_render_filter_bar($filters); ?>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="fyei-kpi-tile">
                    <div class="fyei-kpi-label">Cases assigned to me</div>
                    <div class="fyei-kpi-value"><?= $assigned ?></div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="fyei-panel">
                    <?php if ($assigned === 0): ?>
                        <div class="fyei-empty">You have no cases currently assigned to you.</div>
                    <?php else: ?>
                        <p class="mb-0">You have <strong><?= $assigned ?></strong> assigned case(s) in this filter range. Issues raised, interviews, and decision throughput land in Milestone 4.</p>
                        <a class="btn btn-sm btn-outline-primary mt-3" href="applications.php?mine=1&amp;<?= e(http_build_query($filters)) ?>">View my cases</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
