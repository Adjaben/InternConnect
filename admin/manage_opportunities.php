<?php
/**
 * Admin — Manage Opportunities
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if (is_post()) {
    require_csrf();
    $oid = (int)input('opportunity_id');
    $action = input_str('action');
    if ($action === 'feature') {
        db()->prepare('UPDATE opportunities SET is_featured = 1 WHERE id = ?')->execute([$oid]);
        flash('success', 'Marked as featured.');
    } elseif ($action === 'unfeature') {
        db()->prepare('UPDATE opportunities SET is_featured = 0 WHERE id = ?')->execute([$oid]);
        flash('success', 'Removed featured flag.');
    } elseif ($action === 'close') {
        db()->prepare("UPDATE opportunities SET status = 'closed' WHERE id = ?")->execute([$oid]);
        flash('success', 'Opportunity closed.');
    } elseif ($action === 'publish') {
        db()->prepare("UPDATE opportunities SET status = 'published' WHERE id = ?")->execute([$oid]);
        flash('success', 'Opportunity published.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM opportunities WHERE id = ?')->execute([$oid]);
        flash('success', 'Opportunity deleted.');
    }
    redirect('manage_opportunities.php');
}

$rows = db()->query(
    "SELECT o.*, c.company_name
     FROM opportunities o
     JOIN companies c ON c.id = o.company_id
     ORDER BY o.created_at DESC
     LIMIT 150"
)->fetchAll();

$pageTitle = 'Manage Opportunities';
$extraCss = ['dashboard.css'];
$activeNav = 'opportunities';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <h1 class="h3 fw-bold mb-4">Opportunities</h1>
            <div class="panel">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Title</th><th>Company</th><th>Status</th><th>Apps</th><th>Featured</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $o): ?>
                            <tr>
                                <td><a href="../opportunity_details.php?id=<?= (int)$o['id'] ?>"><?= e($o['title']) ?></a></td>
                                <td><?= e($o['company_name']) ?></td>
                                <td><span class="badge text-bg-secondary"><?= e($o['status']) ?></span></td>
                                <td><?= (int)$o['applications_count'] ?></td>
                                <td><?= (int)$o['is_featured'] ? 'Yes' : 'No' ?></td>
                                <td class="text-nowrap">
                                    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="opportunity_id" value="<?= (int)$o['id'] ?>">
                                        <?php if ((int)$o['is_featured']): ?>
                                            <button name="action" value="unfeature" class="btn btn-sm btn-outline-secondary">Unfeature</button>
                                        <?php else: ?>
                                            <button name="action" value="feature" class="btn btn-sm btn-outline-primary">Feature</button>
                                        <?php endif; ?>
                                        <?php if ($o['status'] === 'published'): ?>
                                            <button name="action" value="close" class="btn btn-sm btn-outline-warning">Close</button>
                                        <?php else: ?>
                                            <button name="action" value="publish" class="btn btn-sm btn-outline-success">Publish</button>
                                        <?php endif; ?>
                                        <button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
