<?php
/**
 * Notifications
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user();

if (is_post() && input_str('action') === 'mark_all') {
    require_csrf();
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([(int)$user['id']]);
    flash('success', 'All notifications marked as read.');
    redirect('notifications.php');
}

if (input_str('read')) {
    $nid = (int)input('read');
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$nid, (int)$user['id']]);
    $n = db()->prepare('SELECT link FROM notifications WHERE id = ? AND user_id = ?');
    $n->execute([$nid, (int)$user['id']]);
    $row = $n->fetch();
    redirect($row && $row['link'] ? $row['link'] : 'notifications.php');
}

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
$stmt->execute([(int)$user['id']]);
$notes = $stmt->fetchAll();

$pageTitle = 'Notifications';
$extraCss = ['dashboard.css'];
$activeNav = 'notifications';
require __DIR__ . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <div class="d-flex justify-content-between mb-4">
                <h1 class="h3 fw-bold mb-0">Notifications</h1>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="mark_all"><button class="btn btn-sm btn-outline-secondary">Mark all read</button></form>
            </div>
            <div class="panel p-0">
                <?php if (!$notes): ?>
                    <p class="p-4 text-muted mb-0">No notifications yet.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($notes as $n): ?>
                            <li class="list-group-item <?= (int)$n['is_read'] ? '' : 'bg-primary-subtle' ?>">
                                <a href="notifications.php?read=<?= (int)$n['id'] ?>" class="text-decoration-none text-dark d-block">
                                    <div class="fw-semibold"><?= e($n['title']) ?></div>
                                    <div class="small"><?= e($n['message']) ?></div>
                                    <div class="small text-muted"><?= e(time_ago($n['created_at'])) ?></div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
