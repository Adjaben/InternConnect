<?php
/**
 * Company Dashboard
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/company_helpers.php';

$company = require_company();

$oppCount = db()->prepare('SELECT COUNT(*) FROM opportunities WHERE company_id = ?');
$oppCount->execute([(int)$company['id']]);
$appsCount = db()->prepare(
    'SELECT COUNT(*) FROM applications a JOIN opportunities o ON o.id = a.opportunity_id WHERE o.company_id = ?'
);
$appsCount->execute([(int)$company['id']]);
$published = db()->prepare("SELECT COUNT(*) FROM opportunities WHERE company_id = ? AND status = 'published'");
$published->execute([(int)$company['id']]);

$recent = db()->prepare(
    "SELECT a.*, u.first_name, u.last_name, o.title, s.label AS status_label, s.color
     FROM applications a
     JOIN users u ON u.id = a.user_id
     JOIN opportunities o ON o.id = a.opportunity_id
     JOIN application_statuses s ON s.id = a.status_id
     WHERE o.company_id = ?
     ORDER BY a.applied_at DESC LIMIT 8"
);
$recent->execute([(int)$company['id']]);
$apps = $recent->fetchAll();

$pageTitle = 'Company Dashboard';
$extraCss = ['dashboard.css'];
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1"><?= e($company['company_name']) ?></h1>
                    <p class="text-muted mb-0">Hiring overview</p>
                </div>
                <a href="create_opportunity.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Post opportunity</a>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-3"><div class="stat-card"><div class="stat-label">Total roles</div><div class="stat-value"><?= (int)$oppCount->fetchColumn() ?></div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-label">Published</div><div class="stat-value"><?= (int)$published->fetchColumn() ?></div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-label">Applications</div><div class="stat-value"><?= (int)$appsCount->fetchColumn() ?></div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-label">Hiring rate</div><div class="stat-value"><?= e((string)($company['hiring_rate'] ?? '—')) ?>%</div></div></div>
            </div>
            <div class="panel">
                <div class="panel-header"><h2 class="h5 mb-0">Recent applications</h2><a href="manage_applications.php" class="small">Manage</a></div>
                <?php if (!$apps): ?>
                    <p class="text-muted mb-0">No applications yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Candidate</th><th>Role</th><th>Match</th><th>Status</th><th>Date</th></tr></thead>
                            <tbody>
                            <?php foreach ($apps as $a): ?>
                                <tr>
                                    <td><?= e($a['first_name'] . ' ' . $a['last_name']) ?></td>
                                    <td><?= e($a['title']) ?></td>
                                    <td><?= $a['match_score'] !== null ? e((string)$a['match_score']) . '%' : '—' ?></td>
                                    <td><span class="badge" style="background:<?= e($a['color']) ?>"><?= e($a['status_label']) ?></span></td>
                                    <td class="small text-muted"><?= e(time_ago($a['applied_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
