<?php
/**
 * Saved Jobs
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_role('student');
$user = current_user();

if (is_post() && input_str('action') === 'unsave') {
    require_csrf();
    db()->prepare('DELETE FROM saved_opportunities WHERE user_id = ? AND opportunity_id = ?')
        ->execute([(int)$user['id'], (int)input('opportunity_id')]);
    flash('success', 'Removed from saved jobs.');
    redirect('saved_jobs.php');
}

$stmt = db()->prepare(
    "SELECT o.*, c.company_name, so.created_at AS saved_at
     FROM saved_opportunities so
     JOIN opportunities o ON o.id = so.opportunity_id
     JOIN companies c ON c.id = o.company_id
     WHERE so.user_id = ?
     ORDER BY so.created_at DESC"
);
$stmt->execute([(int)$user['id']]);
$jobs = $stmt->fetchAll();

$pageTitle = 'Saved Jobs';
$extraCss = ['dashboard.css'];
$activeNav = 'saved';
require __DIR__ . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <h1 class="h3 fw-bold mb-4">Saved opportunities</h1>
            <div class="row g-4">
                <?php foreach ($jobs as $job): ?>
                    <div class="col-md-6">
                        <article class="opportunity-card">
                            <h2 class="h6"><a href="opportunity_details.php?id=<?= (int)$job['id'] ?>" class="text-decoration-none text-dark"><?= e($job['title']) ?></a></h2>
                            <div class="small text-muted mb-3"><?= e($job['company_name']) ?> · Saved <?= e(time_ago($job['saved_at'])) ?></div>
                            <form method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="unsave">
                                <input type="hidden" name="opportunity_id" value="<?= (int)$job['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                            <a href="apply.php?id=<?= (int)$job['id'] ?>" class="btn btn-sm btn-primary">Apply</a>
                        </article>
                    </div>
                <?php endforeach; ?>
                <?php if (!$jobs): ?>
                    <div class="col-12"><div class="alert alert-light border">No saved jobs yet.</div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
