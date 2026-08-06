<?php
/**
 * Opportunities listing with filters
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/recommendation_engine.php';

$keyword = input_str('q');
$location = input_str('location');
$industry = input_str('industry');
$jobType = input_str('job_type');
$remote = input_str('remote');
$hybrid = input_str('hybrid');
$minGpa = input_str('gpa');
$degree = input_str('degree');
$experience = input_str('experience');
$salaryMin = input_str('salary_min');
$skillId = input_str('skill');
$interestId = input_str('interest');
$sort = input_str('sort', 'newest');
$page = max(1, (int)input('page', 1));

$industries = db()->query('SELECT id, name FROM industries ORDER BY name')->fetchAll();
$skills = db()->query('SELECT id, name FROM skills ORDER BY name')->fetchAll();
$interests = db()->query('SELECT id, name FROM interests ORDER BY name')->fetchAll();

$where = ["o.status = 'published'"];
$params = [];

if ($keyword !== '') {
    $where[] = '(o.title LIKE ? OR o.description LIKE ? OR c.company_name LIKE ?)';
    $like = '%' . $keyword . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($location !== '') {
    $where[] = 'o.location LIKE ?';
    $params[] = '%' . $location . '%';
}
if ($industry !== '') {
    $where[] = 'o.industry_id = ?';
    $params[] = (int)$industry;
}
if ($jobType !== '') {
    $where[] = 'o.job_type = ?';
    $params[] = $jobType;
}
if ($remote === '1') {
    $where[] = 'o.is_remote = 1';
}
if ($hybrid === '1') {
    $where[] = 'o.is_hybrid = 1';
}
if ($minGpa !== '') {
    $where[] = '(o.required_gpa IS NULL OR o.required_gpa <= ?)';
    $params[] = (float)$minGpa;
}
if ($degree !== '') {
    $where[] = 'o.required_degree LIKE ?';
    $params[] = '%' . $degree . '%';
}
if ($experience !== '') {
    $where[] = 'o.required_experience_years <= ?';
    $params[] = (float)$experience;
}
if ($salaryMin !== '') {
    $where[] = '(o.salary_max IS NULL OR o.salary_max >= ?)';
    $params[] = (float)$salaryMin;
}
if ($skillId !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM opportunity_skills os WHERE os.opportunity_id = o.id AND os.skill_id = ?)';
    $params[] = (int)$skillId;
}
if ($interestId !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM opportunity_interests oi WHERE oi.opportunity_id = o.id AND oi.interest_id = ?)';
    $params[] = (int)$interestId;
}

$whereSql = implode(' AND ', $where);
$countStmt = db()->prepare(
    "SELECT COUNT(*) FROM opportunities o JOIN companies c ON c.id = o.company_id WHERE $whereSql"
);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pager = paginate($total, $page, 9);

$order = match ($sort) {
    'deadline' => 'o.application_deadline ASC',
    'popular' => 'o.applications_count DESC',
    'location' => 'o.location ASC',
    'match' => 'o.created_at DESC', // match sorted after scoring when logged in
    default => 'o.created_at DESC',
};

$sql = "SELECT o.*, c.company_name, c.logo_path, i.name AS industry_name
        FROM opportunities o
        JOIN companies c ON c.id = o.company_id
        LEFT JOIN industries i ON i.id = o.industry_id
        WHERE $whereSql
        ORDER BY $order
        LIMIT {$pager['per_page']} OFFSET {$pager['offset']}";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$user = current_user();
if ($user && $user['role'] === 'student') {
    $context = get_user_recommendation_context((int)$user['id']);
    foreach ($jobs as &$job) {
        $scored = score_opportunity($job, $context);
        $job['match_score'] = $scored['score'];
    }
    unset($job);
    if ($sort === 'match') {
        usort($jobs, static fn($a, $b) => ($b['match_score'] ?? 0) <=> ($a['match_score'] ?? 0));
    }

    // Log search
    if ($keyword !== '' || $location !== '' || $industry !== '') {
        db()->prepare(
            'INSERT INTO user_search_history (user_id, keyword, filters_json, results_count) VALUES (?, ?, ?, ?)'
        )->execute([
            (int)$user['id'],
            $keyword ?: null,
            json_encode([
                'location' => $location,
                'industry' => $industry,
                'job_type' => $jobType,
                'remote' => $remote,
                'skill' => $skillId,
            ]),
            $total,
        ]);
    }
}

$pageTitle = 'Opportunities';
$activeNav = 'opportunities';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container py-4">
        <h1 class="h2 fw-bold mb-1">Internship opportunities</h1>
        <p class="text-muted mb-0"><?= (int)$total ?> roles found</p>
    </div>
</section>
<section class="py-4">
    <div class="container">
        <form class="filter-panel mb-4" method="get">
            <div class="row g-2">
                <div class="col-md-3"><input type="search" name="q" class="form-control" placeholder="Keyword" value="<?= e($keyword) ?>"></div>
                <div class="col-md-2"><input type="text" name="location" class="form-control" placeholder="Location" value="<?= e($location) ?>"></div>
                <div class="col-md-2">
                    <select name="industry" class="form-select">
                        <option value="">Industry</option>
                        <?php foreach ($industries as $ind): ?>
                            <option value="<?= (int)$ind['id'] ?>" <?= $industry === (string)$ind['id'] ? 'selected' : '' ?>><?= e($ind['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="job_type" class="form-select">
                        <option value="">Job type</option>
                        <?php foreach (['internship','full_time','part_time'] as $jt): ?>
                            <option value="<?= $jt ?>" <?= $jobType === $jt ? 'selected' : '' ?>><?= e(str_replace('_',' ',$jt)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="sort" class="form-select">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="deadline" <?= $sort === 'deadline' ? 'selected' : '' ?>>Closest deadline</option>
                        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most popular</option>
                        <option value="location" <?= $sort === 'location' ? 'selected' : '' ?>>Location</option>
                        <?php if ($user && $user['role'] === 'student'): ?>
                            <option value="match" <?= $sort === 'match' ? 'selected' : '' ?>>Highest match</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-1"><button class="btn btn-primary w-100" type="submit">Go</button></div>
            </div>
            <div class="row g-2 mt-2">
                <div class="col-md-2"><input type="number" step="0.01" name="gpa" class="form-control" placeholder="Max required GPA" value="<?= e($minGpa) ?>"></div>
                <div class="col-md-2"><input type="text" name="degree" class="form-control" placeholder="Degree" value="<?= e($degree) ?>"></div>
                <div class="col-md-2"><input type="number" step="0.1" name="experience" class="form-control" placeholder="Max exp. years" value="<?= e($experience) ?>"></div>
                <div class="col-md-2"><input type="number" name="salary_min" class="form-control" placeholder="Min salary" value="<?= e($salaryMin) ?>"></div>
                <div class="col-md-2">
                    <select name="skill" class="form-select">
                        <option value="">Skill</option>
                        <?php foreach ($skills as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= $skillId === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="interest" class="form-select">
                        <option value="">Interest</option>
                        <?php foreach ($interests as $i): ?>
                            <option value="<?= (int)$i['id'] ?>" <?= $interestId === (string)$i['id'] ? 'selected' : '' ?>><?= e($i['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mt-2 d-flex gap-3">
                <label class="form-check"><input class="form-check-input" type="checkbox" name="remote" value="1" <?= $remote === '1' ? 'checked' : '' ?>> Remote</label>
                <label class="form-check"><input class="form-check-input" type="checkbox" name="hybrid" value="1" <?= $hybrid === '1' ? 'checked' : '' ?>> Hybrid</label>
            </div>
        </form>

        <div class="row g-4">
            <?php foreach ($jobs as $job): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="opportunity-card h-100">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge text-bg-light border"><?= e($job['industry_name'] ?: 'General') ?></span>
                            <?php if (isset($job['match_score'])): ?>
                                <span class="match-pill"><?= e((string)round((float)$job['match_score'])) ?>% match</span>
                            <?php endif; ?>
                        </div>
                        <h2 class="h6"><a class="text-decoration-none text-dark" href="opportunity_details.php?id=<?= (int)$job['id'] ?>"><?= e($job['title']) ?></a></h2>
                        <div class="small text-muted mb-2"><?= e($job['company_name']) ?> · <?= e($job['location'] ?: 'Flexible') ?></div>
                        <p class="small text-muted"><?= e(mb_strimwidth(strip_tags($job['description']), 0, 100, '…')) ?></p>
                        <div class="d-flex flex-wrap gap-1">
                            <?php if ($job['is_remote']): ?><span class="badge bg-info-subtle text-info">Remote</span><?php endif; ?>
                            <?php if ($job['is_hybrid']): ?><span class="badge bg-primary-subtle text-primary">Hybrid</span><?php endif; ?>
                            <span class="badge bg-secondary-subtle text-secondary"><?= e(str_replace('_', ' ', $job['job_type'])) ?></span>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
            <?php if (!$jobs): ?>
                <div class="col-12"><div class="alert alert-light border">No opportunities match your filters.</div></div>
            <?php endif; ?>
        </div>

        <?php if ($pager['pages'] > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($p = 1; $p <= $pager['pages']; $p++): ?>
                        <?php
                        $qs = $_GET;
                        $qs['page'] = $p;
                        ?>
                        <li class="page-item <?= $p === $pager['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e(http_build_query($qs)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
