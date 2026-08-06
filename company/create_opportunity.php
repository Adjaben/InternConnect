<?php
/**
 * Create Opportunity
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/company_helpers.php';

$company = require_company();
$errors = [];
$industries = db()->query('SELECT id, name FROM industries ORDER BY name')->fetchAll();
$eduLevels = db()->query('SELECT id, name FROM education_levels ORDER BY sort_order')->fetchAll();
$skills = db()->query('SELECT id, name FROM skills ORDER BY name')->fetchAll();
$interests = db()->query('SELECT id, name FROM interests ORDER BY name')->fetchAll();

$data = [
    'title' => '', 'description' => '', 'responsibilities' => '', 'requirements' => '', 'benefits' => '',
    'location' => $company['location'] ?? '', 'job_type' => 'internship', 'status' => 'published',
];

if (is_post()) {
    require_csrf();
    $data = array_merge($data, [
        'title' => input_str('title'),
        'description' => input_str('description'),
        'responsibilities' => input_str('responsibilities'),
        'requirements' => input_str('requirements'),
        'benefits' => input_str('benefits'),
        'location' => input_str('location'),
        'job_type' => input_str('job_type', 'internship'),
        'status' => input_str('status', 'published'),
    ]);
    if ($data['title'] === '' || $data['description'] === '') {
        $errors[] = 'Title and description are required.';
    }
    if (!$errors) {
        $slug = unique_slug('opportunities', slugify($data['title']));
        $stmt = db()->prepare(
            'INSERT INTO opportunities
             (company_id, title, slug, description, responsibilities, requirements, benefits,
              location, is_remote, is_hybrid, job_type, salary_min, salary_max, salary_currency,
              duration_months, application_deadline, positions_available, required_gpa,
              required_degree, required_education_level_id, required_experience_years,
              industry_id, status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            (int)$company['id'],
            $data['title'],
            $slug,
            $data['description'],
            $data['responsibilities'],
            $data['requirements'],
            $data['benefits'],
            $data['location'],
            input_str('is_remote') === '1' ? 1 : 0,
            input_str('is_hybrid') === '1' ? 1 : 0,
            $data['job_type'],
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
            in_array($data['status'], ['draft', 'published', 'closed'], true) ? $data['status'] : 'published',
        ]);
        $oppId = (int)db()->lastInsertId();

        $skillIns = db()->prepare('INSERT INTO opportunity_skills (opportunity_id, skill_id, is_required) VALUES (?,?,?)');
        foreach (($_POST['required_skills'] ?? []) as $sid) {
            $skillIns->execute([$oppId, (int)$sid, 1]);
        }
        foreach (($_POST['preferred_skills'] ?? []) as $sid) {
            $skillIns->execute([$oppId, (int)$sid, 0]);
        }
        $intIns = db()->prepare('INSERT INTO opportunity_interests (opportunity_id, interest_id) VALUES (?,?)');
        foreach (($_POST['interests'] ?? []) as $iid) {
            $intIns->execute([$oppId, (int)$iid]);
        }

        flash('success', 'Opportunity created.');
        redirect('company_dashboard.php');
    }
}

$pageTitle = 'Create Opportunity';
$extraCss = ['dashboard.css'];
$activeNav = 'create';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <h1 class="h3 fw-bold mb-4">Post an opportunity</h1>
            <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?></div><?php endif; ?>
            <form method="post" class="panel">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" value="<?= e($data['title']) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4" required><?= e($data['description']) ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Responsibilities</label>
                        <textarea name="responsibilities" class="form-control" rows="3"><?= e($data['responsibilities']) ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Requirements</label>
                        <textarea name="requirements" class="form-control" rows="3"><?= e($data['requirements']) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Benefits</label>
                        <textarea name="benefits" class="form-control" rows="2"><?= e($data['benefits']) ?></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control" value="<?= e($data['location']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Job type</label>
                        <select name="job_type" class="form-select">
                            <?php foreach (['internship','full_time','part_time'] as $jt): ?>
                                <option value="<?= $jt ?>"><?= e(str_replace('_',' ',$jt)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Industry</label>
                        <select name="industry_id" class="form-select">
                            <option value="">Select…</option>
                            <?php foreach ($industries as $ind): ?>
                                <option value="<?= (int)$ind['id'] ?>"><?= e($ind['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Salary min</label><input type="number" name="salary_min" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">Salary max</label><input type="number" name="salary_max" class="form-control"></div>
                    <div class="col-md-2"><label class="form-label">Currency</label><input type="text" name="salary_currency" class="form-control" value="GHS"></div>
                    <div class="col-md-2"><label class="form-label">Duration (mo)</label><input type="number" name="duration_months" class="form-control"></div>
                    <div class="col-md-2"><label class="form-label">Positions</label><input type="number" name="positions_available" class="form-control" value="1" min="1"></div>
                    <div class="col-md-4"><label class="form-label">Deadline</label><input type="date" name="application_deadline" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Required GPA</label><input type="number" step="0.01" name="required_gpa" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Required degree</label><input type="text" name="required_degree" class="form-control"></div>
                    <div class="col-md-4">
                        <label class="form-label">Education level</label>
                        <select name="required_education_level_id" class="form-select">
                            <option value="">Any</option>
                            <?php foreach ($eduLevels as $lvl): ?>
                                <option value="<?= (int)$lvl['id'] ?>"><?= e($lvl['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Required experience (yrs)</label><input type="number" step="0.1" name="required_experience_years" class="form-control" value="0"></div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="is_remote" value="1"> Remote</label>
                        <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="is_hybrid" value="1"> Hybrid</label>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Required skills</label>
                        <div class="checkbox-grid">
                            <?php foreach ($skills as $s): ?>
                                <label class="form-check"><input class="form-check-input" type="checkbox" name="required_skills[]" value="<?= (int)$s['id'] ?>"> <?= e($s['name']) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Preferred skills</label>
                        <div class="checkbox-grid">
                            <?php foreach ($skills as $s): ?>
                                <label class="form-check"><input class="form-check-input" type="checkbox" name="preferred_skills[]" value="<?= (int)$s['id'] ?>"> <?= e($s['name']) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Related interests</label>
                        <div class="d-flex flex-wrap gap-3">
                            <?php foreach ($interests as $i): ?>
                                <label class="form-check"><input class="form-check-input" type="checkbox" name="interests[]" value="<?= (int)$i['id'] ?>"> <?= e($i['name']) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <button class="btn btn-primary" type="submit">Create opportunity</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
