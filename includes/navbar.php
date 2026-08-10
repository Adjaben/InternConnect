<?php
/**
 * InternLink - Navbar
 */
declare(strict_types=1);
$user = $user ?? current_user();
$unread = $user ? unread_notification_count((int)$user['id']) : 0;
$base = rtrim(APP_URL, '/');
?>
<nav class="navbar navbar-expand-lg navbar-dark il-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e($base) ?>/index.php">
            <i class="bi bi-briefcase-fill me-1"></i><?= e(APP_NAME) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/opportunities.php">Opportunities</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/search.php">Search</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/about.php">About</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/contact.php">Contact</a></li>
            </ul>
            <ul class="navbar-nav align-items-lg-center gap-lg-1">
                <?php if ($user): ?>
                    <?php if ($user['role'] === 'student'): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/recommendations.php">For You</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/my_applications.php">Applications</a></li>
                    <?php elseif ($user['role'] === 'company'): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/company/company_dashboard.php">Company</a></li>
                    <?php elseif ($user['role'] === 'admin'): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/admin/admin_dashboard.php">Admin</a></li>
                    <?php elseif (in_array($user['role'], ['super_admin', 'project_analyst', 'credit_analyst'], true)): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/<?= e(dashboard_for_role($user['role'])) ?>">FYEI Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/fyei/applications.php">FYEI Cases</a></li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="<?= e($base) ?>/notifications.php" title="Notifications">
                            <i class="bi bi-bell"></i>
                            <?php if ($unread > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= (int)$unread ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
                            <img src="<?= e(upload_url($user['profile_photo'] ?? null)) ?>" alt="" class="nav-avatar me-1">
                            <?= e($user['first_name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><a class="dropdown-item" href="<?= e($base) ?>/<?= e(dashboard_for_role($user['role'])) ?>">Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= e($base) ?>/profile.php">Profile</a></li>
                            <li><a class="dropdown-item" href="<?= e($base) ?>/edit_profile.php">Edit Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= e($base) ?>/logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>/login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-light btn-sm ms-lg-2 px-3" href="<?= e($base) ?>/register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
