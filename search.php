<?php
/**
 * Advanced Search (alias UI focused on search)
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

// Reuse opportunities filters via redirect with query string for simplicity when empty GET
if (!$_GET) {
    // show dedicated search landing
}

$industries = db()->query('SELECT id, name FROM industries ORDER BY name')->fetchAll();
$skills = db()->query('SELECT id, name FROM skills ORDER BY name')->fetchAll();

$pageTitle = 'Search';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container py-5 text-center">
        <h1 class="fw-bold mb-3">Search internships</h1>
        <p class="text-muted mb-4">Combine keywords with filters for GPA, skills, location, salary, and more.</p>
        <form action="opportunities.php" method="get" class="row g-2 justify-content-center">
            <div class="col-md-6">
                <input type="search" name="q" class="form-control form-control-lg" placeholder="e.g. PHP, marketing, Accra…" autofocus>
            </div>
            <div class="col-md-auto">
                <button class="btn btn-primary btn-lg px-4" type="submit">Search</button>
            </div>
        </form>
    </div>
</section>
<section class="py-5">
    <div class="container">
        <h2 class="h5 mb-3">Quick filters</h2>
        <form action="opportunities.php" method="get" class="panel">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Keyword</label>
                    <input type="text" name="q" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Industry</label>
                    <select name="industry" class="form-select">
                        <option value="">Any</option>
                        <?php foreach ($industries as $ind): ?>
                            <option value="<?= (int)$ind['id'] ?>"><?= e($ind['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Skill</label>
                    <select name="skill" class="form-select">
                        <option value="">Any</option>
                        <?php foreach ($skills as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Job type</label>
                    <select name="job_type" class="form-select">
                        <option value="">Any</option>
                        <option value="internship">Internship</option>
                        <option value="full_time">Full time</option>
                        <option value="part_time">Part time</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Max required GPA</label>
                    <input type="number" step="0.01" name="gpa" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Min salary</label>
                    <input type="number" name="salary_min" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sort by</label>
                    <select name="sort" class="form-select">
                        <option value="newest">Newest</option>
                        <option value="deadline">Closest deadline</option>
                        <option value="popular">Most popular</option>
                        <option value="match">Highest match</option>
                        <option value="location">Location</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="remote" value="1"> Remote</label>
                    <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="hybrid" value="1"> Hybrid</label>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Apply filters</button>
                </div>
            </div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
