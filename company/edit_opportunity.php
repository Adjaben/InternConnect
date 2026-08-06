<?php
/**
 * Edit / Delete Opportunity
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/company_helpers.php';

$company = require_company();
$id = (int)input('id');

$stmt = db()->prepare('SELECT * FROM opportunities WHERE id = ? AND company_id = ? LIMIT 1');
$stmt->execute([$id, (int)$company['id']]);
$job = $stmt->fetch();
if (!$job) {
    flash('error', 'Opportunity not found.');
    redirect('company_dashboard.php');
}

$industries = db()->query('SELECT id, name FROM industries ORDER BY name')->fetchAll();
$eduLevels = db()->query('SELECT id, name FROM education_levels ORDER BY sort_order')->fetchAll();
$skills = db()->query('SELECT id, name FROM skills ORDER BY name')->fetchAll();

$reqSkillsStmt = db()->prepare('SELECT skill_id FROM opportunity_skills WHERE opportunity_id = ? AND is_required = 1');
$reqSkillsStmt->execute([$id]);
$requiredSkillIds = array_map('intval', $reqSkillsStmt->fetchAll(PDO::FETCH_COLUMN));
$prefSkillsStmt = db()->prepare('SELECT skill_id FROM opportunity_skills WHERE opportunity_id = ? AND is_required = 0');
$prefSkillsStmt->execute([$id]);
$preferredSkillIds = array_map('intval', $prefSkillsStmt->fetchAll(PDO::FETCH_COLUMN));

if (is_post()) {
    require_csrf();
    $action = input_str('action', 'save');
    if ($action === 'delete') {
        db()->prepare('DELETE FROM opportunities WHERE id = ? AND company_id = ?')->execute([$id, (int)$company['id']]);
        flash('success', 'Opportunity deleted.');
        redirect('company_dashboard.php');
    }

    db()->prepare(
        'UPDATE opportunities SET
            title=?, description=?, responsibilities=?, requirements=?, benefits=?,
            location=?, is_remote=?, is_hybrid=?, job_type=?, salary_min=?, salary_max=?,
            salary_currency=?, duration_months=?, application_deadline=?, positions_available=?,
            required_gpa=?, required_degree=?, required_education_level_id=?, required_experience_years=?,
            industry_id=?, status=?
         WHERE id=? AND company_id=?'
    )->execute([
        input_str('title'),
        input_str('description'),
        input_str('responsibilities'),
        input_str('requirements'),
        input_str('benefits'),
        input_str('location'),
        input_str('is_remote') === '1' ? 1 : 0,
        input_str('is_hybrid') === '1' ? 1 : 0,
        input_str('job_type', 'internship'),
        input_str('salary_min') !== '' ? (float)input_str('salary_min') : null,
        input_str('salary_max') !== '' ? (float)input_str('salary_max') : null,
        input_str('salary_currency', 'GHS'),
        input_str('duration_months') !== '' ? (int)input_str('duration_months') : null,
        input_str('application_deadline') ?: null,
        max(1, (int)input_str('positions_available', '1')),
        input_str('required_gpa') !== '' ? (float)input_str('required_gpa') : null,
        input_str('required_degree') ?: null,
        input_str('required_education_level_id') !== '' ? (int)input_str('required_education_level_id') : null,
        (float)input_str('required_experience_years', '0'),
        input_str('industry_id') !== '' ? (int)input_str('industry_id') : null,
        input_str('status', 'published'),
        $id,
        (int)$company['id'],
    ]);

    db()->prepare('DELETE FROM opportunity_skills WHERE opportunity_id = ?')->execute([$id]);
    $skillIns = db()->prepare('INSERT INTO opportunity_skills (opportunity_id, skill_id, is_required) VALUES (?,?,?)');
    foreach (($_POST['required_skills'] ?? []) as $sid) {
        $skillIns->execute([$id, (int)$sid, 1]);
    }
    foreach (($_POST['preferred_skills'] ?? []) as $sid) {
        $skillIns->execute([$id, (int)$sid, 0]);
    }

    flash('success', 'Opportunity updated.');
    redirect('edit_opportunity.php?id=' . $id);
}

$pageTitle = 'Edit Opportunity';
$extraCss = ['dashboard.css'];
$activeNav = 'create';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <h1 class="h3 fw-bold mb-4">Edit opportunity</h1>
            <form method="post" class="panel mb-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <div class="row g-3">
                    <div class="col-12"><label class="form-label">Title</label><input type="text" name="title" class="form-control" value="<?= e($job['title']) ?>" required></div>
                    <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="4" required><?= e($job['description']) ?></textarea></div>
                    <div class="col-md-6"><label class="form-label">Responsibilities</label><textarea name="responsibilities" class="form-control" rows="3"><?= e((string)$job['responsibilities']) ?></textarea></div>
                    <div class="col-md-6"><label class="form-label">Requirements</label><textarea name="requirements" class="form-control" rows="3"><?= e((string)$job['requirements']) ?></textarea></div>
                    <div class="col-12"><label class="form-label">Benefits</label><textarea name="benefits" class="form-control" rows="2"><?= e((string)$job['benefits']) ?></textarea></div>
                    <div class="col-md-4"><label class="form-label">Location</label><input type="text" name="location" class="form-control" value="<?= e((string)$job['location']) ?>"></div>
                    <div class="col-md-4">
                        <label class="form-label">Job type</label>
                        <select name="job_type" class="form-select">
                            <?php foreach (['internship','full_time','part_time'] as $jt): ?>
                                <option value="<?= $jt ?>" <?= $job['job_type'] === $jt ? 'selected' : '' ?>><?= e(str_replace('_',' ',$jt)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Industry</label>
                        <select name="industry_id" class="form-select">
                            <option value="">Select…</option>
                            <?php foreach ($industries as $ind): ?>
                                <option value="<?= (int)$ind['id'] ?>" <?= (int)$job['industry_id'] === (int)$ind['id'] ? 'selected' : '' ?>><?= e($ind['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Salary min</label><input type="number" name="salary_min" class="form-control" value="<?= e((string)$job['salary_min']) ?>"></div>
                    <div class="col-md-3"><label class="form-label">Salary max</label><input type="number" name="salary_max" class="form-control" value="<?= e((string)$job['salary_max']) ?>"></div>
                    <div class="col-md-2"><label class="form-label">Currency</label><input type="text" name="salary_currency" class="form-control" value="<?= e($job['salary_currency']) ?>"></div>
                    <div class="col-md-2"><label class="form-label">Duration</label><input type="number" name="duration_months" class="form-control" value="<?= e((string)$job['duration_months']) ?>"></div>
                    <div class="col-md-2"><label class="form-label">Positions</label><input type="number" name="positions_available" class="form-control" value="<?= e((string)$job['positions_available']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Deadline</label><input type="date" name="application_deadline" class="form-control" value="<?= e((string)$job['application_deadline']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Required GPA</label><input type="number" step="0.01" name="required_gpa" class="form-control" value="<?= e((string)$job['required_gpa']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Required degree</label><input type="text" name="required_degree" class="form-control" value="<?= e((string)$job['required_degree']) ?>"></div>
                    <div class="col-md-4">
                        <label class="form-label">Education level</label>
                        <select name="required_education_level_id" class="form-select">
                            <option value="">Any</option>
                            <?php foreach ($eduLevels as $lvl): ?>
                                <option value="<?= (int)$lvl['id'] ?>" <?= (int)$job['required_education_level_id'] === (int)$lvl['id'] ? 'selected' : '' ?>><?= e($lvl['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Experience (yrs)</label><input type="number" step="0.1" name="required_experience_years" class="form-control" value="<?= e((string)$job['required_experience_years']) ?>"></div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <?php foreach (['draft','published','closed','archived'] as $st): ?>
                                <option value="<?= $st ?>" <?= $job['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="is_remote" value="1" <?= (int)$job['is_remote'] ? 'checked' : '' ?>> Remote</label>
                        <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="is_hybrid" value="1" <?= (int)$job['is_hybrid'] ? 'checked' : '' ?>> Hybrid</label>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Required skills</label>
                        <?php foreach ($skills as $s): ?>
                            <label class="form-check"><input class="form-check-input" type="checkbox" name="required_skills[]" value="<?= (int)$s['id'] ?>" <?= in_array((int)$s['id'], $requiredSkillIds, true) ? 'checked' : '' ?>> <?= e($s['name']) ?></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Preferred skills</label>
                        <?php foreach ($skills as $s): ?>
                            <label class="form-check"><input class="form-check-input" type="checkbox" name="preferred_skills[]" value="<?= (int)$s['id'] ?>" <?= in_array((int)$s['id'], $preferredSkillIds, true) ? 'checked' : '' ?>> <?= e($s['name']) ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Save changes</button>
                    <a href="../opportunity_details.php?id=<?= $id ?>" class="btn btn-outline-secondary">Preview</a>
                </div>
            </form>
            <form method="post" onsubmit="return confirm('Delete this opportunity?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button class="btn btn-outline-danger" type="submit">Delete opportunity</button>
            </form>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
