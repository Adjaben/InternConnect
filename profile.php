<?php
/**
 * View Profile
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$viewId = (int)(input('id') ?: $user['id']);

// Students can view own profile; companies/admins can view candidate profiles
if ($viewId !== (int)$user['id'] && !in_array($user['role'], ['company', 'admin'], true)) {
    flash('error', 'Access denied.');
    redirect('profile.php');
}

$stmt = db()->prepare(
    'SELECT u.*, el.name AS education_level_name
     FROM users u
     LEFT JOIN education_levels el ON el.id = u.education_level_id
     WHERE u.id = ? AND u.is_deleted = 0 LIMIT 1'
);
$stmt->execute([$viewId]);
$profile = $stmt->fetch();
if (!$profile) {
    flash('error', 'User not found.');
    redirect('dashboard.php');
}

$skills = db()->prepare(
    'SELECT s.name, s.category, us.proficiency FROM user_skills us
     JOIN skills s ON s.id = us.skill_id WHERE us.user_id = ? ORDER BY s.category, s.name'
);
$skills->execute([$viewId]);
$skillRows = $skills->fetchAll();

$interests = db()->prepare(
    'SELECT i.name FROM user_interests ui JOIN interests i ON i.id = ui.interest_id WHERE ui.user_id = ?'
);
$interests->execute([$viewId]);
$interestNames = $interests->fetchAll(PDO::FETCH_COLUMN);

$industries = db()->prepare(
    'SELECT i.name FROM user_preferred_industries upi JOIN industries i ON i.id = upi.industry_id WHERE upi.user_id = ?'
);
$industries->execute([$viewId]);
$industryNames = $industries->fetchAll(PDO::FETCH_COLUMN);

$isOwn = $viewId === (int)$user['id'];
$pageTitle = $isOwn ? 'My Profile' : ($profile['first_name'] . ' ' . $profile['last_name']);
$extraCss = ['profile.css', 'dashboard.css'];
$activeNav = 'profile';
require __DIR__ . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php if ($isOwn) require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="<?= $isOwn ? 'dashboard-main' : 'container py-4' ?>">
        <div class="<?= $isOwn ? 'container-fluid py-4' : '' ?>">
            <div class="profile-hero mb-4">
                <div class="d-flex flex-wrap align-items-center gap-4">
                    <img src="<?= e(upload_url($profile['profile_photo'])) ?>" class="profile-photo" alt="">
                    <div class="flex-grow-1">
                        <h1 class="h3 fw-bold mb-1"><?= e($profile['first_name'] . ' ' . $profile['last_name']) ?></h1>
                        <p class="text-muted mb-2"><?= e($profile['degree'] ?: 'Student') ?><?= $profile['university'] ? ' · ' . e($profile['university']) : '' ?></p>
                        <div class="d-flex flex-wrap gap-3 small text-muted">
                            <?php if ($profile['location']): ?><span><i class="bi bi-geo-alt"></i> <?= e($profile['location']) ?></span><?php endif; ?>
                            <?php if ($profile['gpa']): ?><span><i class="bi bi-mortarboard"></i> GPA <?= e((string)$profile['gpa']) ?></span><?php endif; ?>
                            <?php if ($profile['availability']): ?><span><i class="bi bi-calendar-check"></i> <?= e(str_replace('_', ' ', $profile['availability'])) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <?php if ($isOwn): ?>
                        <a href="edit_profile.php" class="btn btn-primary">Edit profile</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="panel mb-4">
                        <h2 class="h5">About</h2>
                        <p class="mb-0"><?= $profile['bio'] ? nl2br(e($profile['bio'])) : '<span class="text-muted">No bio yet.</span>' ?></p>
                    </div>
                    <div class="panel mb-4">
                        <h2 class="h5">Experience</h2>
                        <p class="mb-1"><strong><?= e((string)($profile['experience_years'] ?? '0')) ?> years</strong></p>
                        <p class="mb-0 text-muted"><?= $profile['experience_summary'] ? nl2br(e($profile['experience_summary'])) : 'No experience summary.' ?></p>
                    </div>
                    <div class="panel">
                        <h2 class="h5">Skills</h2>
                        <?php
                        $grouped = [];
                        foreach ($skillRows as $s) {
                            $grouped[$s['category']][] = $s;
                        }
                        if (!$grouped): ?>
                            <p class="text-muted mb-0">No skills listed.</p>
                        <?php else:
                            foreach ($grouped as $cat => $items): ?>
                                <div class="mb-3">
                                    <div class="small text-uppercase text-muted mb-2"><?= e($cat) ?></div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($items as $item): ?>
                                            <span class="skill-chip"><?= e($item['name']) ?> <small><?= e($item['proficiency']) ?></small></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach;
                        endif; ?>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="panel mb-4">
                        <h2 class="h5">Education</h2>
                        <ul class="list-unstyled mb-0 profile-meta">
                            <li><strong>Level:</strong> <?= e($profile['education_level_name'] ?: '—') ?></li>
                            <li><strong>Degree:</strong> <?= e($profile['degree'] ?: '—') ?></li>
                            <li><strong>University:</strong> <?= e($profile['university'] ?: '—') ?></li>
                            <li><strong>Grad year:</strong> <?= e((string)($profile['expected_graduation_year'] ?: '—')) ?></li>
                            <li><strong>Nationality:</strong> <?= e($profile['nationality'] ?: '—') ?></li>
                        </ul>
                    </div>
                    <div class="panel mb-4">
                        <h2 class="h5">Preferences</h2>
                        <p class="small mb-1"><strong>Interests</strong></p>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php foreach ($interestNames as $n): ?><span class="badge text-bg-light border"><?= e($n) ?></span><?php endforeach; ?>
                            <?php if (!$interestNames): ?><span class="text-muted small">None</span><?php endif; ?>
                        </div>
                        <p class="small mb-1"><strong>Industries</strong></p>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php foreach ($industryNames as $n): ?><span class="badge text-bg-light border"><?= e($n) ?></span><?php endforeach; ?>
                        </div>
                        <p class="small mb-0"><strong>Locations:</strong> <?= e($profile['preferred_locations'] ?: '—') ?></p>
                    </div>
                    <div class="panel">
                        <h2 class="h5">Links</h2>
                        <ul class="list-unstyled mb-0">
                            <?php if ($profile['portfolio_url']): ?><li><a href="<?= e($profile['portfolio_url']) ?>" target="_blank" rel="noopener">Portfolio</a></li><?php endif; ?>
                            <?php if ($profile['linkedin_url']): ?><li><a href="<?= e($profile['linkedin_url']) ?>" target="_blank" rel="noopener">LinkedIn</a></li><?php endif; ?>
                            <?php if ($profile['github_url']): ?><li><a href="<?= e($profile['github_url']) ?>" target="_blank" rel="noopener">GitHub</a></li><?php endif; ?>
                            <?php if ($profile['resume_path']): ?><li><a href="<?= e(upload_url($profile['resume_path'])) ?>" target="_blank" rel="noopener">Resume / CV</a></li><?php endif; ?>
                            <?php if (!$profile['portfolio_url'] && !$profile['linkedin_url'] && !$profile['github_url'] && !$profile['resume_path']): ?>
                                <li class="text-muted">No links yet.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
