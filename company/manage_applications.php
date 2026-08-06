<?php
/**
 * Manage Applications — accept / reject / shortlist + message + download CV
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/company_helpers.php';

$company = require_company();
$statuses = db()->query('SELECT * FROM application_statuses ORDER BY sort_order')->fetchAll();
$statusMap = [];
foreach ($statuses as $s) {
    $statusMap[$s['name']] = (int)$s['id'];
}

if (is_post()) {
    require_csrf();
    $appId = (int)input('application_id');
    $action = input_str('action');

    $check = db()->prepare(
        'SELECT a.*, o.title, o.company_id, u.id AS candidate_id, u.first_name
         FROM applications a
         JOIN opportunities o ON o.id = a.opportunity_id
         JOIN users u ON u.id = a.user_id
         WHERE a.id = ? AND o.company_id = ? LIMIT 1'
    );
    $check->execute([$appId, (int)$company['id']]);
    $app = $check->fetch();

    if ($app) {
        if (in_array($action, ['accepted', 'rejected', 'shortlisted', 'under_review'], true) && isset($statusMap[$action])) {
            db()->prepare('UPDATE applications SET status_id = ?, company_notes = ? WHERE id = ?')
                ->execute([$statusMap[$action], input_str('company_notes'), $appId]);
            db()->prepare(
                'INSERT INTO application_analytics (application_id, event_type, actor_user_id, meta_json)
                 VALUES (?, \'status_changed\', ?, ?)'
            )->execute([$appId, (int)current_user()['id'], json_encode(['status' => $action])]);

            if ($action === 'accepted') {
                db()->prepare('UPDATE companies SET total_hires = total_hires + 1 WHERE id = ?')->execute([(int)$company['id']]);
            }

            notify_user(
                (int)$app['candidate_id'],
                'Application update',
                'Your application for ' . $app['title'] . ' is now: ' . str_replace('_', ' ', $action),
                $action === 'accepted' ? 'success' : 'application',
                '../my_applications.php'
            );
            flash('success', 'Application updated.');
        }

        if ($action === 'message') {
            $body = input_str('message_body');
            if ($body !== '') {
                db()->prepare(
                    'INSERT INTO messages (sender_id, receiver_id, application_id, subject, body)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([
                    (int)current_user()['id'],
                    (int)$app['candidate_id'],
                    $appId,
                    'Regarding: ' . $app['title'],
                    $body,
                ]);
                notify_user((int)$app['candidate_id'], 'New message from ' . $company['company_name'], $body, 'info', '../notifications.php');
                flash('success', 'Message sent.');
            }
        }
    }
    redirect('manage_applications.php' . (input_str('opportunity_id') ? '?opportunity_id=' . (int)input('opportunity_id') : ''));
}

$oppFilter = (int)input('opportunity_id');
$sql = "SELECT a.*, u.first_name, u.last_name, u.email, u.gpa, u.degree, u.profile_photo,
               o.title, o.id AS opportunity_id, s.label AS status_label, s.color, s.name AS status_name
        FROM applications a
        JOIN users u ON u.id = a.user_id
        JOIN opportunities o ON o.id = a.opportunity_id
        JOIN application_statuses s ON s.id = a.status_id
        WHERE o.company_id = ?";
$params = [(int)$company['id']];
if ($oppFilter > 0) {
    $sql .= ' AND o.id = ?';
    $params[] = $oppFilter;
}
$sql .= ' ORDER BY a.applied_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$apps = $stmt->fetchAll();

$opps = db()->prepare('SELECT id, title FROM opportunities WHERE company_id = ? ORDER BY created_at DESC');
$opps->execute([(int)$company['id']]);
$oppList = $opps->fetchAll();

$pageTitle = 'Manage Applications';
$extraCss = ['dashboard.css'];
$activeNav = 'applications';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
                <h1 class="h3 fw-bold mb-0">Applications</h1>
                <form method="get" class="d-flex gap-2">
                    <select name="opportunity_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All roles</option>
                        <?php foreach ($oppList as $o): ?>
                            <option value="<?= (int)$o['id'] ?>" <?= $oppFilter === (int)$o['id'] ? 'selected' : '' ?>><?= e($o['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php if (!$oppList): ?>
                <div class="alert alert-info">Post an opportunity first. <a href="create_opportunity.php">Create one</a></div>
            <?php endif; ?>

            <?php foreach ($apps as $a): ?>
                <div class="panel mb-3">
                    <div class="d-flex flex-wrap justify-content-between gap-3">
                        <div class="d-flex gap-3">
                            <img src="<?= e(upload_url($a['profile_photo'])) ?>" class="rounded-circle" width="56" height="56" alt="" style="object-fit:cover">
                            <div>
                                <div class="fw-semibold"><?= e($a['first_name'] . ' ' . $a['last_name']) ?></div>
                                <div class="small text-muted"><?= e($a['title']) ?> · <?= e($a['degree'] ?: 'Student') ?> · GPA <?= e((string)($a['gpa'] ?: '—')) ?></div>
                                <div class="small">Match: <strong><?= e((string)($a['match_score'] ?? '—')) ?>%</strong>
                                    · Skills <?= e((string)($a['skill_match'] ?? '—')) ?>%
                                    · Edu <?= e((string)($a['education_match'] ?? '—')) ?>%</div>
                                <span class="badge mt-1" style="background:<?= e($a['color']) ?>"><?= e($a['status_label']) ?></span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-start">
                            <a class="btn btn-sm btn-outline-primary" href="../profile.php?id=<?= (int)$a['user_id'] ?>">Profile</a>
                            <?php if ($a['resume_path']): ?>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(upload_url($a['resume_path'])) ?>" target="_blank">Download CV</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($a['cover_letter_text']): ?>
                        <p class="small mt-3 mb-0"><strong>Cover letter:</strong> <?= e(mb_strimwidth($a['cover_letter_text'], 0, 280, '…')) ?></p>
                    <?php endif; ?>
                    <div class="row g-2 mt-3">
                        <div class="col-lg-7">
                            <form method="post" class="d-flex flex-wrap gap-2 align-items-end">
                                <?= csrf_field() ?>
                                <input type="hidden" name="application_id" value="<?= (int)$a['id'] ?>">
                                <input type="hidden" name="opportunity_id" value="<?= (int)$a['opportunity_id'] ?>">
                                <div>
                                    <label class="form-label small mb-1">Update status</label>
                                    <select name="action" class="form-select form-select-sm">
                                        <option value="under_review">Under review</option>
                                        <option value="shortlisted">Shortlist</option>
                                        <option value="accepted">Accept</option>
                                        <option value="rejected">Reject</option>
                                    </select>
                                </div>
                                <div class="flex-grow-1">
                                    <label class="form-label small mb-1">Notes</label>
                                    <input type="text" name="company_notes" class="form-control form-control-sm" value="<?= e((string)$a['company_notes']) ?>">
                                </div>
                                <button class="btn btn-sm btn-primary" type="submit">Save</button>
                            </form>
                        </div>
                        <div class="col-lg-5">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="application_id" value="<?= (int)$a['id'] ?>">
                                <input type="hidden" name="action" value="message">
                                <div class="input-group input-group-sm">
                                    <input type="text" name="message_body" class="form-control" placeholder="Send a message…" required>
                                    <button class="btn btn-outline-primary" type="submit">Send</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$apps): ?><div class="alert alert-light border">No applications found.</div><?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
