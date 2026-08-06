<?php
/**
 * Admin — Manage Companies
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if (is_post()) {
    require_csrf();
    $cid = (int)input('company_id');
    $action = input_str('action');
    if ($action === 'verify') {
        db()->prepare('UPDATE companies SET is_verified = 1 WHERE id = ?')->execute([$cid]);
        flash('success', 'Company verified.');
    } elseif ($action === 'unverify') {
        db()->prepare('UPDATE companies SET is_verified = 0 WHERE id = ?')->execute([$cid]);
        flash('success', 'Verification removed.');
    } elseif ($action === 'deactivate') {
        db()->prepare('UPDATE companies SET is_active = 0 WHERE id = ?')->execute([$cid]);
        flash('success', 'Company deactivated.');
    } elseif ($action === 'activate') {
        db()->prepare('UPDATE companies SET is_active = 1 WHERE id = ?')->execute([$cid]);
        flash('success', 'Company activated.');
    }
    redirect('manage_companies.php');
}

$companies = db()->query(
    "SELECT c.*, i.name AS industry_name, u.email AS owner_email
     FROM companies c
     LEFT JOIN industries i ON i.id = c.industry_id
     JOIN users u ON u.id = c.user_id
     ORDER BY c.created_at DESC"
)->fetchAll();

$pageTitle = 'Manage Companies';
$extraCss = ['dashboard.css'];
$activeNav = 'companies';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <h1 class="h3 fw-bold mb-4">Companies</h1>
            <div class="panel">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Company</th><th>Industry</th><th>Owner</th><th>Verified</th><th>Active</th><th>Apps</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($companies as $c): ?>
                            <tr>
                                <td><?= e($c['company_name']) ?></td>
                                <td><?= e($c['industry_name'] ?: '—') ?></td>
                                <td class="small"><?= e($c['owner_email']) ?></td>
                                <td><?= (int)$c['is_verified'] ? 'Yes' : 'No' ?></td>
                                <td><?= (int)$c['is_active'] ? 'Yes' : 'No' ?></td>
                                <td><?= (int)$c['total_applications_received'] ?></td>
                                <td>
                                    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="company_id" value="<?= (int)$c['id'] ?>">
                                        <?php if ((int)$c['is_verified']): ?>
                                            <button name="action" value="unverify" class="btn btn-sm btn-outline-secondary">Unverify</button>
                                        <?php else: ?>
                                            <button name="action" value="verify" class="btn btn-sm btn-outline-success">Verify</button>
                                        <?php endif; ?>
                                        <?php if ((int)$c['is_active']): ?>
                                            <button name="action" value="deactivate" class="btn btn-sm btn-outline-warning">Deactivate</button>
                                        <?php else: ?>
                                            <button name="action" value="activate" class="btn btn-sm btn-outline-primary">Activate</button>
                                        <?php endif; ?>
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
