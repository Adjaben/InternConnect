<?php
/**
 * InternLink - Sidebar for dashboards
 * Expects: $activeNav (string key)
 */
declare(strict_types=1);
$user = $user ?? current_user();
$activeNav = $activeNav ?? '';
$base = rtrim(APP_URL, '/');
$role = $user['role'] ?? 'student';
?>
<aside class="il-sidebar">
    <div class="il-sidebar-inner">
        <div class="text-center mb-4">
            <img src="<?= e(upload_url($user['profile_photo'] ?? null)) ?>" class="sidebar-avatar mb-2" alt="">
            <h6 class="mb-0"><?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></h6>
            <small class="text-muted text-capitalize"><?= e($role) ?></small>
        </div>
        <nav class="nav flex-column gap-1">
            <?php if ($role === 'student'): ?>
                <a class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= e($base) ?>/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
                <a class="nav-link <?= $activeNav === 'opportunities' ? 'active' : '' ?>" href="<?= e($base) ?>/opportunities.php"><i class="bi bi-briefcase me-2"></i>Opportunities</a>
                <a class="nav-link <?= $activeNav === 'recommendations' ? 'active' : '' ?>" href="<?= e($base) ?>/recommendations.php"><i class="bi bi-stars me-2"></i>Recommendations</a>
                <a class="nav-link <?= $activeNav === 'applications' ? 'active' : '' ?>" href="<?= e($base) ?>/my_applications.php"><i class="bi bi-file-earmark-check me-2"></i>My Applications</a>
                <a class="nav-link <?= $activeNav === 'saved' ? 'active' : '' ?>" href="<?= e($base) ?>/saved_jobs.php"><i class="bi bi-bookmark me-2"></i>Saved Jobs</a>
                <a class="nav-link <?= $activeNav === 'profile' ? 'active' : '' ?>" href="<?= e($base) ?>/profile.php"><i class="bi bi-person me-2"></i>Profile</a>
                <a class="nav-link <?= $activeNav === 'notifications' ? 'active' : '' ?>" href="<?= e($base) ?>/notifications.php"><i class="bi bi-bell me-2"></i>Notifications</a>
            <?php elseif ($role === 'company'): ?>
                <a class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= e($base) ?>/company/company_dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
                <a class="nav-link <?= $activeNav === 'create' ? 'active' : '' ?>" href="<?= e($base) ?>/company/create_opportunity.php"><i class="bi bi-plus-circle me-2"></i>Post Opportunity</a>
                <a class="nav-link <?= $activeNav === 'applications' ? 'active' : '' ?>" href="<?= e($base) ?>/company/manage_applications.php"><i class="bi bi-people me-2"></i>Applications</a>
                <a class="nav-link <?= $activeNav === 'profile' ? 'active' : '' ?>" href="<?= e($base) ?>/company/company_profile.php"><i class="bi bi-building me-2"></i>Company Profile</a>
            <?php elseif ($role === 'admin'): ?>
                <a class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= e($base) ?>/admin/admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
                <a class="nav-link <?= $activeNav === 'users' ? 'active' : '' ?>" href="<?= e($base) ?>/admin/manage_users.php"><i class="bi bi-people me-2"></i>Users</a>
                <a class="nav-link <?= $activeNav === 'companies' ? 'active' : '' ?>" href="<?= e($base) ?>/admin/manage_companies.php"><i class="bi bi-building me-2"></i>Companies</a>
                <a class="nav-link <?= $activeNav === 'opportunities' ? 'active' : '' ?>" href="<?= e($base) ?>/admin/manage_opportunities.php"><i class="bi bi-briefcase me-2"></i>Opportunities</a>
            <?php endif; ?>
        </nav>
    </div>
</aside>
