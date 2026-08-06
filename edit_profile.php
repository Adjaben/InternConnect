<?php
/**
 * Edit Profile + Delete Account
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();
$userId = (int)$user['id'];
$errors = [];

$eduLevels = db()->query('SELECT id, name FROM education_levels ORDER BY sort_order')->fetchAll();
$allSkills = db()->query('SELECT id, name, category FROM skills ORDER BY category, name')->fetchAll();
$allInterests = db()->query('SELECT id, name FROM interests ORDER BY name')->fetchAll();
$allIndustries = db()->query('SELECT id, name FROM industries ORDER BY name')->fetchAll();

$userSkillIds = db()->prepare('SELECT skill_id FROM user_skills WHERE user_id = ?');
$userSkillIds->execute([$userId]);
$selectedSkills = array_map('intval', $userSkillIds->fetchAll(PDO::FETCH_COLUMN));

$userInterestIds = db()->prepare('SELECT interest_id FROM user_interests WHERE user_id = ?');
$userInterestIds->execute([$userId]);
$selectedInterests = array_map('intval', $userInterestIds->fetchAll(PDO::FETCH_COLUMN));

$userIndustryIds = db()->prepare('SELECT industry_id FROM user_preferred_industries WHERE user_id = ?');
$userIndustryIds->execute([$userId]);
$selectedIndustries = array_map('intval', $userIndustryIds->fetchAll(PDO::FETCH_COLUMN));

if (is_post()) {
    require_csrf();
    $action = input_str('action', 'save');

    if ($action === 'delete') {
        $result = delete_account($userId, $_POST['password'] ?? '');
        if ($result['success']) {
            flash('success', 'Your account has been deleted.');
            redirect('index.php');
        }
        $errors = $result['errors'];
    } else {
        try {
            $photoPath = $user['profile_photo'];
            if (!empty($_FILES['profile_photo']['name'])) {
                $photoPath = upload_file($_FILES['profile_photo'], 'profile_photos', ALLOWED_IMAGE_TYPES, MAX_PROFILE_PHOTO_SIZE);
            }
            $resumePath = $user['resume_path'];
            if (!empty($_FILES['resume']['name'])) {
                $resumePath = upload_file($_FILES['resume'], 'resume', ALLOWED_DOC_TYPES, MAX_DOCUMENT_SIZE);
            }

            $jobTypes = $_POST['preferred_job_types'] ?? [];
            if (!is_array($jobTypes)) {
                $jobTypes = [];
            }
            $allowedTypes = ['full_time', 'part_time', 'remote', 'hybrid', 'internship'];
            $jobTypes = array_values(array_intersect($jobTypes, $allowedTypes));

            $stmt = db()->prepare(
                'UPDATE users SET
                    first_name=?, last_name=?, phone=?, location=?, nationality=?,
                    university=?, degree=?, education_level_id=?, expected_graduation_year=?,
                    gpa=?, experience_years=?, experience_summary=?, bio=?, certificates=?,
                    portfolio_url=?, linkedin_url=?, github_url=?, preferred_locations=?,
                    preferred_job_types=?, availability=?, profile_photo=?, resume_path=?
                 WHERE id=?'
            );
            $eduId = input_str('education_level_id');
            $gradYear = input_str('expected_graduation_year');
            $gpa = input_str('gpa');
            $stmt->execute([
                input_str('first_name'),
                input_str('last_name'),
                input_str('phone'),
                input_str('location'),
                input_str('nationality'),
                input_str('university'),
                input_str('degree'),
                $eduId !== '' ? (int)$eduId : null,
                $gradYear !== '' ? (int)$gradYear : null,
                $gpa !== '' ? (float)$gpa : null,
                (float)input_str('experience_years', '0'),
                input_str('experience_summary'),
                input_str('bio'),
                input_str('certificates'),
                input_str('portfolio_url'),
                input_str('linkedin_url'),
                input_str('github_url'),
                input_str('preferred_locations'),
                $jobTypes ? implode(',', $jobTypes) : null,
                input_str('availability', 'flexible'),
                $photoPath,
                $resumePath,
                $userId,
            ]);

            // Skills
            db()->prepare('DELETE FROM user_skills WHERE user_id = ?')->execute([$userId]);
            $skillInsert = db()->prepare('INSERT INTO user_skills (user_id, skill_id, proficiency) VALUES (?, ?, ?)');
            foreach (($_POST['skills'] ?? []) as $skillId) {
                $skillInsert->execute([$userId, (int)$skillId, 'intermediate']);
            }

            db()->prepare('DELETE FROM user_interests WHERE user_id = ?')->execute([$userId]);
            $intInsert = db()->prepare('INSERT INTO user_interests (user_id, interest_id) VALUES (?, ?)');
            foreach (($_POST['interests'] ?? []) as $iid) {
                $intInsert->execute([$userId, (int)$iid]);
            }

            db()->prepare('DELETE FROM user_preferred_industries WHERE user_id = ?')->execute([$userId]);
            $indInsert = db()->prepare('INSERT INTO user_preferred_industries (user_id, industry_id) VALUES (?, ?)');
            foreach (($_POST['industries'] ?? []) as $iid) {
                $indInsert->execute([$userId, (int)$iid]);
            }

            flash('success', 'Profile updated successfully.');
            redirect('profile.php');
        } catch (Throwable $e) {
            $errors[] = APP_DEBUG ? $e->getMessage() : 'Could not update profile.';
        }
    }

    // refresh selections after failed post
    $selectedSkills = array_map('intval', $_POST['skills'] ?? $selectedSkills);
    $selectedInterests = array_map('intval', $_POST['interests'] ?? $selectedInterests);
    $selectedIndustries = array_map('intval', $_POST['industries'] ?? $selectedIndustries);
    $user = array_merge($user, [
        'first_name' => input_str('first_name', $user['first_name']),
        'last_name' => input_str('last_name', $user['last_name']),
        'phone' => input_str('phone', (string)$user['phone']),
        'location' => input_str('location', (string)$user['location']),
        'bio' => input_str('bio', (string)$user['bio']),
    ]);
}

$prefTypes = array_filter(explode(',', (string)($user['preferred_job_types'] ?? '')));

$pageTitle = 'Edit Profile';
$extraCss = ['profile.css', 'dashboard.css'];
$activeNav = 'profile';
require __DIR__ . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <h1 class="h3 fw-bold mb-4">Edit profile</h1>
            <?php if ($errors): ?>
                <div class="alert alert-danger"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="panel mb-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">First name</label>
                        <input type="text" name="first_name" class="form-control" value="<?= e($user['first_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Last name</label>
                        <input type="text" name="last_name" class="form-control" value="<?= e($user['last_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?= e((string)$user['phone']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control" value="<?= e((string)$user['location']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nationality</label>
                        <input type="text" name="nationality" class="form-control" value="<?= e((string)$user['nationality']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">University</label>
                        <input type="text" name="university" class="form-control" value="<?= e((string)$user['university']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Degree</label>
                        <input type="text" name="degree" class="form-control" value="<?= e((string)$user['degree']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Education level</label>
                        <select name="education_level_id" class="form-select">
                            <option value="">Select…</option>
                            <?php foreach ($eduLevels as $lvl): ?>
                                <option value="<?= (int)$lvl['id'] ?>" <?= (int)$user['education_level_id'] === (int)$lvl['id'] ? 'selected' : '' ?>><?= e($lvl['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Expected graduation year</label>
                        <input type="number" name="expected_graduation_year" class="form-control" min="2000" max="2100" value="<?= e((string)$user['expected_graduation_year']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">GPA</label>
                        <input type="number" step="0.01" min="0" max="4" name="gpa" class="form-control" value="<?= e((string)$user['gpa']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Experience (years)</label>
                        <input type="number" step="0.1" min="0" name="experience_years" class="form-control" value="<?= e((string)$user['experience_years']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Experience summary</label>
                        <textarea name="experience_summary" class="form-control" rows="3"><?= e((string)$user['experience_summary']) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Bio</label>
                        <textarea name="bio" class="form-control" rows="4"><?= e((string)$user['bio']) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Certificates</label>
                        <textarea name="certificates" class="form-control" rows="2" placeholder="Comma-separated or short list"><?= e((string)$user['certificates']) ?></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Portfolio URL</label>
                        <input type="url" name="portfolio_url" class="form-control" value="<?= e((string)$user['portfolio_url']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">LinkedIn</label>
                        <input type="url" name="linkedin_url" class="form-control" value="<?= e((string)$user['linkedin_url']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">GitHub</label>
                        <input type="url" name="github_url" class="form-control" value="<?= e((string)$user['github_url']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Preferred locations</label>
                        <input type="text" name="preferred_locations" class="form-control" value="<?= e((string)$user['preferred_locations']) ?>" placeholder="Accra, Remote">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Availability</label>
                        <select name="availability" class="form-select">
                            <?php foreach (['immediate','1_month','3_months','flexible'] as $a): ?>
                                <option value="<?= $a ?>" <?= ($user['availability'] ?? '') === $a ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $a)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label d-block">Preferred job types</label>
                        <?php foreach (['internship','full_time','part_time','remote','hybrid'] as $t): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="preferred_job_types[]" value="<?= $t ?>" id="jt_<?= $t ?>" <?= in_array($t, $prefTypes, true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="jt_<?= $t ?>"><?= e(str_replace('_', ' ', $t)) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Skills</label>
                        <div class="checkbox-grid">
                            <?php foreach ($allSkills as $skill): ?>
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="skills[]" value="<?= (int)$skill['id'] ?>" <?= in_array((int)$skill['id'], $selectedSkills, true) ? 'checked' : '' ?>>
                                    <?= e($skill['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Career interests</label>
                        <?php foreach ($allInterests as $interest): ?>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="interests[]" value="<?= (int)$interest['id'] ?>" <?= in_array((int)$interest['id'], $selectedInterests, true) ? 'checked' : '' ?>>
                                <?= e($interest['name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Preferred industries</label>
                        <?php foreach ($allIndustries as $ind): ?>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="industries[]" value="<?= (int)$ind['id'] ?>" <?= in_array((int)$ind['id'], $selectedIndustries, true) ? 'checked' : '' ?>>
                                <?= e($ind['name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Profile photo</label>
                        <input type="file" name="profile_photo" class="form-control" accept="image/*">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Resume / CV</label>
                        <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Save changes</button>
                    <a href="profile.php" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>

            <div class="panel border-danger-subtle">
                <h2 class="h5 text-danger">Delete account</h2>
                <p class="text-muted">This soft-deletes your account. Enter your password to confirm.</p>
                <form method="post" onsubmit="return confirm('Delete your account permanently?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-6">
                            <input type="password" name="password" class="form-control" placeholder="Current password" required>
                        </div>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-outline-danger">Delete account</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
