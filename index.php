<?php
/**
 * Home / Landing
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$featured = [];
try {
    $stmt = db()->query(
        "SELECT o.*, c.company_name, c.logo_path
         FROM opportunities o
         JOIN companies c ON c.id = o.company_id
         WHERE o.status = 'published'
         ORDER BY o.is_featured DESC, o.created_at DESC
         LIMIT 6"
    );
    $featured = $stmt->fetchAll();
} catch (Throwable $e) {
    $featured = [];
}

$pageTitle = 'Find Your Next Internship';
require __DIR__ . '/includes/header.php';
?>
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center min-vh-75 py-5">
            <div class="col-lg-6 hero-copy animate-fade-up">
                <p class="hero-brand mb-2"><?= e(APP_NAME) ?></p>
                <h1 class="display-4 fw-bold text-white mb-3">Internships that match your future</h1>
                <p class="lead text-white-50 mb-4">Smart recommendations connect students and graduates to opportunities that fit skills, GPA, location, and career goals.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="opportunities.php" class="btn btn-light btn-lg px-4">Browse Opportunities</a>
                    <a href="register.php" class="btn btn-outline-light btn-lg px-4">Get Started</a>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block">
                <div class="hero-visual animate-float">
                    <div class="hero-stat-card">
                        <div class="h2 mb-0 text-primary" id="statOpps"><?= count($featured) ? '+' : '0' ?></div>
                        <div class="small text-muted">Featured roles</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">Featured opportunities</h2>
                <p class="text-muted mb-0">Hand-picked roles from verified companies</p>
            </div>
            <a href="opportunities.php" class="btn btn-outline-primary">View all</a>
        </div>
        <div class="row g-4">
            <?php if (!$featured): ?>
                <div class="col-12"><div class="alert alert-info">No opportunities yet. Import the database sample data to see listings.</div></div>
            <?php endif; ?>
            <?php foreach ($featured as $job): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="opportunity-card h-100">
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <div class="company-logo-sm"><?= e(strtoupper(substr($job['company_name'], 0, 1))) ?></div>
                            <div>
                                <h3 class="h6 mb-1"><a href="opportunity_details.php?id=<?= (int)$job['id'] ?>" class="stretched-link text-decoration-none text-dark"><?= e($job['title']) ?></a></h3>
                                <div class="text-muted small"><?= e($job['company_name']) ?></div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 small text-muted mb-3">
                            <span><i class="bi bi-geo-alt"></i> <?= e($job['location'] ?: 'Flexible') ?></span>
                            <?php if ($job['is_remote']): ?><span class="badge bg-info-subtle text-info">Remote</span><?php endif; ?>
                            <?php if ($job['is_hybrid']): ?><span class="badge bg-primary-subtle text-primary">Hybrid</span><?php endif; ?>
                        </div>
                        <p class="small text-muted mb-0"><?= e(mb_strimwidth(strip_tags($job['description']), 0, 110, '…')) ?></p>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5 bg-soft">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-md-4">
                <div class="feature-block">
                    <i class="bi bi-stars feature-icon"></i>
                    <h3 class="h5 mt-3">Smart matching</h3>
                    <p class="text-muted mb-0">Recommendations scored 0–100 from skills, GPA, interests, and search history.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-block">
                    <i class="bi bi-shield-check feature-icon"></i>
                    <h3 class="h5 mt-3">Secure accounts</h3>
                    <p class="text-muted mb-0">Hashed passwords, CSRF protection, and session security built in.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-block">
                    <i class="bi bi-building feature-icon"></i>
                    <h3 class="h5 mt-3">Company tools</h3>
                    <p class="text-muted mb-0">Post roles, review applicants, shortlist talent, and track hiring analytics.</p>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
