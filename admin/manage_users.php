<?php
/**
 * Admin — Manage Users
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if (is_post()) {
    require_csrf();
    $uid = (int)input('user_id');
    $action = input_str('action');
    if ($action === 'deactivate') {
        db()->prepare('UPDATE users SET is_active = 0 WHERE id = ? AND role <> \'admin\'')->execute([$uid]);
        flash('success', 'User deactivated.');
    } elseif ($action === 'activate') {
        db()->prepare('UPDATE users SET is_active = 1 WHERE id = ?')->execute([$uid]);
        flash('success', 'User activated.');
    } elseif ($action === 'delete') {
        db()->prepare('UPDATE users SET is_deleted = 1, is_active = 0 WHERE id = ? AND role <> \'admin\'')->execute([$uid]);
        flash('success', 'User deleted.');
    }
    redirect('manage_users.php');
}

$q = input_str('q');
$sql = "SELECT id, first_name, last_name, email, role, is_active, email_verified, created_at
        FROM users WHERE is_deleted = 0";
$params = [];
if ($q !== '') {
    $sql .= ' AND (email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY created_at DESC LIMIT 100';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
$extraCss = ['dashboard.css'];
$activeNav = 'users';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <div class="d-flex justify-content-between mb-4">
                <h1 class="h3 fw-bold mb-0">Users</h1>
                <form method="get" class="d-flex gap-2">
                    <input type="search" name="q" class="form-control form-control-sm" placeholder="Search…" value="<?= e($q) ?>">
                    <button class="btn btn-sm btn-primary">Search</button>
                </form>
            </div>
            <div class="panel">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Verified</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
                                <td><?= e($u['email']) ?></td>
                                <td><?= e($u['role']) ?></td>
                                <td><?= (int)$u['is_active'] ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Inactive</span>' ?></td>
                                <td><?= (int)$u['email_verified'] ? 'Yes' : 'No' ?></td>
                                <td class="text-nowrap">
                                    <?php if ($u['role'] !== 'admin'): ?>
                                        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <?php if ((int)$u['is_active']): ?>
                                                <button name="action" value="deactivate" class="btn btn-sm btn-outline-warning">Deactivate</button>
                                            <?php else: ?>
                                                <button name="action" value="activate" class="btn btn-sm btn-outline-success">Activate</button>
                                            <?php endif; ?>
                                            <button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete user?')">Delete</button>
                                        </form>
                                    <?php endif; ?>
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
