<?php
/**
 * Admin Dashboard
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$stats = [
    'users' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role='student' AND is_deleted=0")->fetchColumn(),
    'companies' => (int)db()->query('SELECT COUNT(*) FROM companies')->fetchColumn(),
    'opportunities' => (int)db()->query("SELECT COUNT(*) FROM opportunities WHERE status='published'")->fetchColumn(),
    'applications' => (int)db()->query('SELECT COUNT(*) FROM applications')->fetchColumn(),
];

$reports = db()->query("SELECT * FROM reports ORDER BY created_at DESC LIMIT 5")->fetchAll();
$recentUsers = db()->query("SELECT id, first_name, last_name, email, role, created_at FROM users WHERE is_deleted=0 ORDER BY created_at DESC LIMIT 8")->fetchAll();

// Simple chart data: applications per day (last 7)
$chartRows = db()->query(
    "SELECT DATE(applied_at) AS d, COUNT(*) AS c
     FROM applications
     WHERE applied_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(applied_at)
     ORDER BY d"
)->fetchAll();
$chartLabels = [];
$chartValues = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('M j', strtotime($day));
    $found = 0;
    foreach ($chartRows as $r) {
        if ($r['d'] === $day) {
            $found = (int)$r['c'];
            break;
        }
    }
    $chartValues[] = $found;
}

if (is_post() && input_str('action') === 'save_settings') {
    require_csrf();
    $keys = ['site_name', 'site_tagline', 'support_email', 'allow_registration', 'maintenance_mode'];
    $upd = db()->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    foreach ($keys as $key) {
        $upd->execute([$key, input_str($key, '0')]);
    }
    flash('success', 'Site settings saved.');
    redirect('admin_dashboard.php');
}

$settings = [];
foreach (db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$pageTitle = 'Admin Dashboard';
$extraCss = ['dashboard.css'];
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <h1 class="h3 fw-bold mb-4">Admin dashboard</h1>
            <div class="row g-3 mb-4">
                <div class="col-md-3"><div class="stat-card"><div class="stat-label">Students</div><div class="stat-value"><?= $stats['users'] ?></div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-label">Companies</div><div class="stat-value"><?= $stats['companies'] ?></div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-label">Open roles</div><div class="stat-value"><?= $stats['opportunities'] ?></div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="stat-label">Applications</div><div class="stat-value"><?= $stats['applications'] ?></div></div></div>
            </div>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="panel mb-4">
                        <h2 class="h5">Applications (7 days)</h2>
                        <canvas id="appsChart" height="140"></canvas>
                    </div>
                    <div class="panel">
                        <h2 class="h5">Recent users</h2>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
                                <tbody>
                                <?php foreach ($recentUsers as $u): ?>
                                    <tr>
                                        <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
                                        <td><?= e($u['email']) ?></td>
                                        <td><span class="badge text-bg-light border"><?= e($u['role']) ?></span></td>
                                        <td class="small text-muted"><?= e(time_ago($u['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="panel mb-4">
                        <h2 class="h5">Site settings</h2>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="save_settings">
                            <div class="mb-2"><label class="form-label">Site name</label><input class="form-control" name="site_name" value="<?= e($settings['site_name'] ?? APP_NAME) ?>"></div>
                            <div class="mb-2"><label class="form-label">Tagline</label><input class="form-control" name="site_tagline" value="<?= e($settings['site_tagline'] ?? '') ?>"></div>
                            <div class="mb-2"><label class="form-label">Support email</label><input class="form-control" name="support_email" value="<?= e($settings['support_email'] ?? '') ?>"></div>
                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="allow_registration" value="1" id="ar" <?= ($settings['allow_registration'] ?? '1') === '1' ? 'checked' : '' ?>><label class="form-check-label" for="ar">Allow registration</label></div>
                            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="maintenance_mode" value="1" id="mm" <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>><label class="form-check-label" for="mm">Maintenance mode</label></div>
                            <button class="btn btn-primary btn-sm" type="submit">Save settings</button>
                        </form>
                    </div>
                    <div class="panel">
                        <h2 class="h5">Reports</h2>
                        <?php if (!$reports): ?>
                            <p class="text-muted mb-0 small">No open reports.</p>
                        <?php else: ?>
                            <?php foreach ($reports as $r): ?>
                                <div class="small border-bottom py-2">
                                    <strong><?= e($r['target_type']) ?> #<?= (int)$r['target_id'] ?></strong> — <?= e($r['reason']) ?>
                                    <div class="text-muted"><?= e($r['status']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('appsChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Applications',
            data: <?= json_encode($chartValues) ?>,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13,110,253,.15)',
            fill: true,
            tension: .35
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
