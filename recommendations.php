<?php
/**
 * Recommendations
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/recommendation_engine.php';

require_role('student');
$user = current_user();
$refresh = input_str('refresh') === '1';
$recs = get_recommendations((int)$user['id'], 20, $refresh);

$pageTitle = 'Recommendations';
$extraCss = ['dashboard.css'];
$extraJs = ['recommendation.js'];
$activeNav = 'recommendations';
require __DIR__ . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">Recommended for you</h1>
                    <p class="text-muted mb-0">Ranked by match score using your profile, skills, and activity.</p>
                </div>
                <a href="recommendations.php?refresh=1" class="btn btn-outline-primary" id="refreshRecs">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </a>
            </div>
            <div class="row g-4" id="recGrid">
                <?php foreach ($recs as $r): ?>
                    <div class="col-md-6 col-xl-4 rec-card-wrap" data-score="<?= e((string)$r['match_score']) ?>">
                        <article class="opportunity-card h-100">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="match-pill"><?= e((string)round((float)$r['match_score'])) ?>% match</span>
                                <span class="small text-muted"><?= e($r['location'] ?: 'Flexible') ?></span>
                            </div>
                            <h2 class="h6"><a href="opportunity_details.php?id=<?= (int)$r['id'] ?>" class="text-decoration-none text-dark"><?= e($r['title']) ?></a></h2>
                            <div class="small text-muted mb-2"><?= e($r['company_name']) ?></div>
                            <?php if (!empty($r['reasons'])): ?>
                                <ul class="small text-muted mb-0 ps-3">
                                    <?php foreach (array_slice($r['reasons'], 0, 2) as $reason): ?>
                                        <li><?= e($reason) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </article>
                    </div>
                <?php endforeach; ?>
                <?php if (!$recs): ?>
                    <div class="col-12"><div class="alert alert-info">Complete your profile and skills to unlock recommendations.</div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
