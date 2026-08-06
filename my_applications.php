<?php
/**
 * My Applications
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_role('student');
$user = current_user();

$stmt = db()->prepare(
    "SELECT a.*, o.title, o.id AS opp_id, c.company_name, s.label AS status_label, s.color, s.name AS status_name
     FROM applications a
     JOIN opportunities o ON o.id = a.opportunity_id
     JOIN companies c ON c.id = o.company_id
     JOIN application_statuses s ON s.id = a.status_id
     WHERE a.user_id = ?
     ORDER BY a.applied_at DESC"
);
$stmt->execute([(int)$user['id']]);
$apps = $stmt->fetchAll();

$pageTitle = 'My Applications';
$extraCss = ['dashboard.css'];
$activeNav = 'applications';
require __DIR__ . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <h1 class="h3 fw-bold mb-4">My applications</h1>
            <div class="panel">
                <?php if (!$apps): ?>
                    <p class="text-muted mb-0">No applications yet. <a href="opportunities.php">Browse opportunities</a></p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                            <tr>
                                <th>Opportunity</th>
                                <th>Status</th>
                                <th>Match</th>
                                <th>Acceptance</th>
                                <th>Applied</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($apps as $a):
                                [$label, $badge] = acceptance_label($a['acceptance_probability'] !== null ? (float)$a['acceptance_probability'] : null);
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($a['title']) ?></div>
                                        <div class="small text-muted"><?= e($a['company_name']) ?></div>
                                    </td>
                                    <td><span class="badge" style="background:<?= e($a['color']) ?>"><?= e($a['status_label']) ?></span></td>
                                    <td><?= $a['match_score'] !== null ? e((string)$a['match_score']) . '%' : '—' ?></td>
                                    <td><span class="badge text-bg-<?= e($badge) ?>"><?= e($label) ?></span></td>
                                    <td class="small text-muted"><?= e(date('M j, Y', strtotime($a['applied_at']))) ?></td>
                                    <td><a class="btn btn-sm btn-outline-primary" href="opportunity_details.php?id=<?= (int)$a['opp_id'] ?>">View</a></td>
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
<?php require __DIR__ . '/includes/footer.php'; ?>
