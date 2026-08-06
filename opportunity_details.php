<?php
/**
 * Opportunity Details + Match Score + Similar
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/recommendation_engine.php';

$id = (int)input('id');
if ($id <= 0) {
    flash('error', 'Opportunity not found.');
    redirect('opportunities.php');
}

$stmt = db()->prepare(
    "SELECT o.*, c.company_name, c.logo_path, c.description AS company_description,
            c.website, c.location AS company_location, c.hiring_rate, c.slug AS company_slug,
            i.name AS industry_name, el.name AS education_level_name
     FROM opportunities o
     JOIN companies c ON c.id = o.company_id
     LEFT JOIN industries i ON i.id = o.industry_id
     LEFT JOIN education_levels el ON el.id = o.required_education_level_id
     WHERE o.id = ? LIMIT 1"
);
$stmt->execute([$id]);
$job = $stmt->fetch();
if (!$job || ($job['status'] !== 'published' && user_role() !== 'admin' && user_role() !== 'company')) {
    flash('error', 'Opportunity not found.');
    redirect('opportunities.php');
}

db()->prepare('UPDATE opportunities SET views_count = views_count + 1 WHERE id = ?')->execute([$id]);

$reqSkills = db()->prepare(
    "SELECT s.name, os.is_required FROM opportunity_skills os JOIN skills s ON s.id = os.skill_id WHERE os.opportunity_id = ?"
);
$reqSkills->execute([$id]);
$skillRows = $reqSkills->fetchAll();

$images = db()->prepare('SELECT * FROM company_images WHERE company_id = ? ORDER BY sort_order LIMIT 6');
$images->execute([(int)$job['company_id']]);
$gallery = $images->fetchAll();

$user = current_user();
$match = null;
$saved = false;
$alreadyApplied = false;

if ($user && $user['role'] === 'student') {
    $match = get_opportunity_match((int)$user['id'], $job);
    $s = db()->prepare('SELECT 1 FROM saved_opportunities WHERE user_id = ? AND opportunity_id = ?');
    $s->execute([(int)$user['id'], $id]);
    $saved = (bool)$s->fetchColumn();
    $a = db()->prepare('SELECT 1 FROM applications WHERE user_id = ? AND opportunity_id = ?');
    $a->execute([(int)$user['id'], $id]);
    $alreadyApplied = (bool)$a->fetchColumn();

    if (is_post() && input_str('action') === 'toggle_save') {
        require_csrf();
        if ($saved) {
            db()->prepare('DELETE FROM saved_opportunities WHERE user_id = ? AND opportunity_id = ?')
                ->execute([(int)$user['id'], $id]);
            flash('success', 'Removed from saved jobs.');
        } else {
            db()->prepare('INSERT IGNORE INTO saved_opportunities (user_id, opportunity_id) VALUES (?, ?)')
                ->execute([(int)$user['id'], $id]);
            flash('success', 'Opportunity saved.');
        }
        redirect('opportunity_details.php?id=' . $id);
    }

    if (is_post() && input_str('action') === 'bookmark_company') {
        require_csrf();
        db()->prepare('INSERT IGNORE INTO bookmarked_companies (user_id, company_id) VALUES (?, ?)')
            ->execute([(int)$user['id'], (int)$job['company_id']]);
        flash('success', 'Company bookmarked.');
        redirect('opportunity_details.php?id=' . $id);
    }
}

$similar = get_similar_opportunities($id, 3);

$pageTitle = $job['title'];
require __DIR__ . '/includes/header.php';
?>
<section class="py-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="panel">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div>
                            <span class="badge text-bg-primary mb-2"><?= e($job['industry_name'] ?: 'Internship') ?></span>
                            <h1 class="h2 fw-bold mb-1"><?= e($job['title']) ?></h1>
                            <div class="text-muted"><?= e($job['company_name']) ?> · <?= e($job['location'] ?: 'Flexible') ?></div>
                        </div>
                        <?php if ($user && $user['role'] === 'student'): ?>
                            <div class="d-flex gap-2 align-items-start">
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_save">
                                    <button class="btn btn-outline-primary btn-sm" type="submit">
                                        <i class="bi bi-bookmark<?= $saved ? '-fill' : '' ?>"></i> <?= $saved ? 'Saved' : 'Save' ?>
                                    </button>
                                </form>
                                <?php if (!$alreadyApplied): ?>
                                    <a href="apply.php?id=<?= $id ?>" class="btn btn-primary btn-sm">Apply now</a>
                                <?php else: ?>
                                    <span class="badge text-bg-success align-self-center">Applied</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <?php if ($job['is_remote']): ?><span class="badge bg-info-subtle text-info">Remote</span><?php endif; ?>
                        <?php if ($job['is_hybrid']): ?><span class="badge bg-primary-subtle text-primary">Hybrid</span><?php endif; ?>
                        <span class="badge bg-secondary-subtle text-secondary"><?= e(str_replace('_', ' ', $job['job_type'])) ?></span>
                        <?php if ($job['duration_months']): ?><span class="badge text-bg-light border"><?= (int)$job['duration_months'] ?> months</span><?php endif; ?>
                        <?php if ($job['application_deadline']): ?><span class="badge text-bg-warning">Deadline <?= e($job['application_deadline']) ?></span><?php endif; ?>
                    </div>

                    <h2 class="h5">Description</h2>
                    <p><?= nl2br(e($job['description'])) ?></p>
                    <?php if ($job['responsibilities']): ?>
                        <h2 class="h5">Responsibilities</h2>
                        <p><?= nl2br(e($job['responsibilities'])) ?></p>
                    <?php endif; ?>
                    <?php if ($job['requirements']): ?>
                        <h2 class="h5">Requirements</h2>
                        <p><?= nl2br(e($job['requirements'])) ?></p>
                    <?php endif; ?>
                    <?php if ($job['benefits']): ?>
                        <h2 class="h5">Benefits</h2>
                        <p><?= nl2br(e($job['benefits'])) ?></p>
                    <?php endif; ?>

                    <h2 class="h5">Skills</h2>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php foreach ($skillRows as $s): ?>
                            <span class="skill-chip"><?= e($s['name']) ?><?= (int)$s['is_required'] ? '' : ' (preferred)' ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="row g-3 small">
                        <div class="col-md-4"><strong>Salary:</strong> <?= e(format_money($job['salary_min'] !== null ? (float)$job['salary_min'] : null, $job['salary_currency'])) ?> – <?= e(format_money($job['salary_max'] !== null ? (float)$job['salary_max'] : null, $job['salary_currency'])) ?></div>
                        <div class="col-md-4"><strong>Positions:</strong> <?= (int)$job['positions_available'] ?></div>
                        <div class="col-md-4"><strong>Applicants:</strong> <?= (int)$job['applications_count'] ?></div>
                        <div class="col-md-4"><strong>Required GPA:</strong> <?= e((string)($job['required_gpa'] ?: 'N/A')) ?></div>
                        <div class="col-md-4"><strong>Degree:</strong> <?= e($job['required_degree'] ?: 'Any') ?></div>
                        <div class="col-md-4"><strong>Experience:</strong> <?= e((string)$job['required_experience_years']) ?> yrs</div>
                    </div>
                </div>

                <?php if ($similar): ?>
                    <div class="panel mt-4">
                        <h2 class="h5">Similar opportunities</h2>
                        <div class="row g-3">
                            <?php foreach ($similar as $sim): ?>
                                <div class="col-md-4">
                                    <a href="opportunity_details.php?id=<?= (int)$sim['id'] ?>" class="text-decoration-none">
                                        <div class="border rounded-3 p-3 h-100">
                                            <div class="fw-semibold text-dark"><?= e($sim['title']) ?></div>
                                            <div class="small text-muted"><?= e($sim['company_name']) ?></div>
                                        </div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <?php if ($match): ?>
                    <div class="panel mb-4 match-panel">
                        <h2 class="h5">Your match</h2>
                        <div class="display-6 fw-bold text-primary mb-2"><?= e((string)round($match['overall'])) ?>%</div>
                        <div class="mb-3">
                            <span class="badge text-bg-<?= e($match['acceptance_badge']) ?>">
                                Acceptance: <?= e($match['acceptance_label']) ?>
                            </span>
                            <div class="small text-muted mt-1">Est. <?= e((string)$match['acceptance_probability']) ?>%</div>
                        </div>
                        <?php foreach ($match['breakdown'] as $label => $val): ?>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small"><span><?= e(ucwords(str_replace('_', ' ', $label))) ?></span><span><?= e((string)round($val)) ?>%</span></div>
                                <div class="progress" style="height:6px"><div class="progress-bar" style="width:<?= (float)$val ?>%"></div></div>
                            </div>
                        <?php endforeach; ?>
                        <hr>
                        <p class="small fw-semibold mb-1">Why recommended</p>
                        <ul class="small mb-0">
                            <?php foreach ($match['reasons'] as $reason): ?>
                                <li><?= e($reason) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="panel">
                    <h2 class="h5">About the company</h2>
                    <p class="small"><?= e(mb_strimwidth(strip_tags((string)$job['company_description']), 0, 220, '…')) ?></p>
                    <?php if ($job['website']): ?><a href="<?= e($job['website']) ?>" target="_blank" rel="noopener">Website</a><?php endif; ?>
                    <?php if ($user && $user['role'] === 'student'): ?>
                        <form method="post" class="mt-3">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="bookmark_company">
                            <button class="btn btn-outline-secondary btn-sm" type="submit">Bookmark company</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($gallery): ?>
                        <div class="row g-2 mt-3">
                            <?php foreach ($gallery as $img): ?>
                                <div class="col-6"><img src="<?= e(upload_url($img['image_path'])) ?>" class="img-fluid rounded" alt=""></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
