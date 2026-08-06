<?php
/**
 * Student Dashboard
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/recommendation_engine.php';

require_role('student');
$user = current_user();
$userId = (int)$user['id'];

$stats = [
    'applications' => 0,
    'saved' => 0,
    'notifications' => unread_notification_count($userId),
];
$stmt = db()->prepare('SELECT COUNT(*) FROM applications WHERE user_id = ?');
$stmt->execute([$userId]);
$stats['applications'] = (int)$stmt->fetchColumn();

$stmt = db()->prepare('SELECT COUNT(*) FROM saved_opportunities WHERE user_id = ?');
$stmt->execute([$userId]);
$stats['saved'] = (int)$stmt->fetchColumn();

$recentApps = db()->prepare(
    "SELECT a.*, o.title, o.slug, c.company_name, s.label AS status_label, s.color
     FROM applications a
     JOIN opportunities o ON o.id = a.opportunity_id
     JOIN companies c ON c.id = o.company_id
     JOIN application_statuses s ON s.id = a.status_id
     WHERE a.user_id = ?
     ORDER BY a.applied_at DESC LIMIT 5"
);
$recentApps->execute([$userId]);
$apps = $recentApps->fetchAll();

$recs = get_recommendations($userId, 4);

$pageTitle = 'Dashboard';
$extraCss = ['dashboard.css'];
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                <div>
                    <h1 class="h3 fw-bold mb-1">Hello, <?= e($user['first_name']) ?></h1>
                    <p class="text-muted mb-0">Here’s your internship activity at a glance.</p>
                </div>
                <a href="opportunities.php" class="btn btn-primary"><i class="bi bi-search me-1"></i>Find internships</a>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-label">Applications</div>
                        <div class="stat-value"><?= (int)$stats['applications'] ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-label">Saved jobs</div>
                        <div class="stat-value"><?= (int)$stats['saved'] ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-label">Unread alerts</div>
                        <div class="stat-value"><?= (int)$stats['notifications'] ?></div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="panel">
                        <div class="panel-header">
                            <h2 class="h5 mb-0">Recent applications</h2>
                            <a href="my_applications.php" class="small">View all</a>
                        </div>
                        <?php if (!$apps): ?>
                            <p class="text-muted mb-0">You haven’t applied yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead><tr><th>Role</th><th>Status</th><th>Match</th><th>Date</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($apps as $a): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold"><?= e($a['title']) ?></div>
                                                <div class="small text-muted"><?= e($a['company_name']) ?></div>
                                            </td>
                                            <td><span class="badge" style="background:<?= e($a['color']) ?>"><?= e($a['status_label']) ?></span></td>
                                            <td><?= $a['match_score'] !== null ? e((string)$a['match_score']) . '%' : '—' ?></td>
                                            <td class="small text-muted"><?= e(time_ago($a['applied_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="panel">
                        <div class="panel-header">
                            <h2 class="h5 mb-0">Top matches</h2>
                            <a href="recommendations.php" class="small">Refresh</a>
                        </div>
                        <?php foreach ($recs as $r): ?>
                            <a href="opportunity_details.php?id=<?= (int)$r['id'] ?>" class="rec-item text-decoration-none">
                                <div class="flex-grow-1">
                                    <div class="fw-semibold text-dark"><?= e($r['title']) ?></div>
                                    <div class="small text-muted"><?= e($r['company_name']) ?></div>
                                </div>
                                <span class="match-pill"><?= e((string)round((float)$r['match_score'])) ?>%</span>
                            </a>
                        <?php endforeach; ?>
                        <?php if (!$recs): ?><p class="text-muted mb-0">Complete your profile for better matches.</p><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
