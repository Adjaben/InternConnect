<?php
/**
 * Apply to opportunity
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/recommendation_engine.php';

require_role('student');
$user = current_user();
$id = (int)input('id');

$stmt = db()->prepare(
    "SELECT o.*, c.company_name, c.hiring_rate, c.user_id AS company_user_id
     FROM opportunities o JOIN companies c ON c.id = o.company_id
     WHERE o.id = ? AND o.status = 'published' LIMIT 1"
);
$stmt->execute([$id]);
$job = $stmt->fetch();
if (!$job) {
    flash('error', 'Opportunity not found.');
    redirect('opportunities.php');
}

$exists = db()->prepare('SELECT id FROM applications WHERE user_id = ? AND opportunity_id = ?');
$exists->execute([(int)$user['id'], $id]);
if ($exists->fetch()) {
    flash('warning', 'You already applied to this role.');
    redirect('my_applications.php');
}

$errors = [];
if (is_post()) {
    require_csrf();
    try {
        $coverPath = null;
        $resumePath = $user['resume_path'];
        if (!empty($_FILES['cover_letter']['name'])) {
            $coverPath = upload_file($_FILES['cover_letter'], 'cover_letters', ALLOWED_DOC_TYPES, MAX_DOCUMENT_SIZE);
        }
        if (!empty($_FILES['resume']['name'])) {
            $resumePath = upload_file($_FILES['resume'], 'resume', ALLOWED_DOC_TYPES, MAX_DOCUMENT_SIZE);
        }
        if (!$resumePath) {
            $errors[] = 'Please upload a CV/resume.';
        }

        if (!$errors) {
            $match = get_opportunity_match((int)$user['id'], $job);
            $pending = db()->query("SELECT id FROM application_statuses WHERE name = 'pending' LIMIT 1")->fetch();
            $statusId = (int)($pending['id'] ?? 1);

            $ins = db()->prepare(
                'INSERT INTO applications
                 (opportunity_id, user_id, status_id, cover_letter_path, resume_path, cover_letter_text,
                  match_score, skill_match, education_match, experience_match, location_match, interest_match,
                  acceptance_probability)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $ins->execute([
                $id,
                (int)$user['id'],
                $statusId,
                $coverPath,
                $resumePath,
                input_str('cover_letter_text'),
                $match['overall'],
                $match['breakdown']['skill_match'],
                $match['breakdown']['education_match'],
                $match['breakdown']['experience_match'],
                $match['breakdown']['location_match'],
                $match['breakdown']['interest_match'],
                $match['acceptance_probability'],
            ]);

            db()->prepare('UPDATE opportunities SET applications_count = applications_count + 1 WHERE id = ?')->execute([$id]);
            db()->prepare('UPDATE companies SET total_applications_received = total_applications_received + 1 WHERE id = ?')
                ->execute([(int)$job['company_id']]);

            notify_user(
                (int)$job['company_user_id'],
                'New application',
                $user['first_name'] . ' applied for ' . $job['title'],
                'application',
                'company/manage_applications.php'
            );
            notify_user(
                (int)$user['id'],
                'Application submitted',
                'Your application for ' . $job['title'] . ' was received.',
                'application',
                'my_applications.php'
            );

            flash('success', 'Application submitted successfully.');
            redirect('my_applications.php');
        }
    } catch (Throwable $e) {
        $errors[] = APP_DEBUG ? $e->getMessage() : 'Could not submit application.';
    }
}

$pageTitle = 'Apply';
require __DIR__ . '/includes/header.php';
?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="panel">
                    <h1 class="h3 fw-bold">Apply — <?= e($job['title']) ?></h1>
                    <p class="text-muted"><?= e($job['company_name']) ?></p>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
                    <?php endif; ?>
                    <form method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label">Cover letter</label>
                            <textarea name="cover_letter_text" class="form-control" rows="6" placeholder="Tell them why you're a great fit…"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Upload cover letter (optional)</label>
                            <input type="file" name="cover_letter" class="form-control" accept=".pdf,.doc,.docx">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Resume / CV <?= $user['resume_path'] ? '(profile CV will be used if empty)' : '' ?></label>
                            <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx" <?= $user['resume_path'] ? '' : 'required' ?>>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit application</button>
                        <a href="opportunity_details.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
