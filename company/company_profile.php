<?php
/**
 * Company Profile
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/company_helpers.php';

$company = require_company();
$industries = db()->query('SELECT id, name FROM industries ORDER BY name')->fetchAll();
$errors = [];

$opps = db()->prepare('SELECT id, title, status, applications_count, created_at FROM opportunities WHERE company_id = ? ORDER BY created_at DESC');
$opps->execute([(int)$company['id']]);
$oppList = $opps->fetchAll();

$gallery = db()->prepare('SELECT * FROM company_images WHERE company_id = ? ORDER BY sort_order');
$gallery->execute([(int)$company['id']]);
$images = $gallery->fetchAll();

if (is_post()) {
    require_csrf();
    try {
        $logo = $company['logo_path'];
        if (!empty($_FILES['logo']['name'])) {
            $logo = upload_file($_FILES['logo'], 'company_logos', ALLOWED_IMAGE_TYPES, MAX_PROFILE_PHOTO_SIZE);
        }
        db()->prepare(
            'UPDATE companies SET company_name=?, industry_id=?, description=?, website=?, email=?, phone=?,
                location=?, address=?, size_range=?, founded_year=?, logo_path=?
             WHERE id=?'
        )->execute([
            input_str('company_name'),
            input_str('industry_id') !== '' ? (int)input_str('industry_id') : null,
            input_str('description'),
            input_str('website'),
            input_str('email'),
            input_str('phone'),
            input_str('location'),
            input_str('address'),
            input_str('size_range', '11-50'),
            input_str('founded_year') !== '' ? (int)input_str('founded_year') : null,
            $logo,
            (int)$company['id'],
        ]);

        if (!empty($_FILES['gallery']['name'][0])) {
            $ins = db()->prepare('INSERT INTO company_images (company_id, image_path, caption) VALUES (?, ?, ?)');
            foreach ($_FILES['gallery']['name'] as $i => $name) {
                if (!$name) continue;
                $file = [
                    'name' => $_FILES['gallery']['name'][$i],
                    'type' => $_FILES['gallery']['type'][$i],
                    'tmp_name' => $_FILES['gallery']['tmp_name'][$i],
                    'error' => $_FILES['gallery']['error'][$i],
                    'size' => $_FILES['gallery']['size'][$i],
                ];
                $path = upload_file($file, 'company_images', ALLOWED_IMAGE_TYPES, MAX_PROFILE_PHOTO_SIZE);
                if ($path) {
                    $ins->execute([(int)$company['id'], $path, null]);
                }
            }
        }

        flash('success', 'Company profile updated.');
        redirect('company_profile.php');
    } catch (Throwable $e) {
        $errors[] = APP_DEBUG ? $e->getMessage() : 'Update failed.';
    }
    $company = current_company();
}

$pageTitle = 'Company Profile';
$extraCss = ['dashboard.css'];
$activeNav = 'profile';
require __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="container-fluid py-4">
            <h1 class="h3 fw-bold mb-4">Company profile</h1>
            <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?></div><?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="panel mb-4">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Company name</label>
                        <input type="text" name="company_name" class="form-control" value="<?= e($company['company_name']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Industry</label>
                        <select name="industry_id" class="form-select">
                            <option value="">Select…</option>
                            <?php foreach ($industries as $ind): ?>
                                <option value="<?= (int)$ind['id'] ?>" <?= (int)$company['industry_id'] === (int)$ind['id'] ? 'selected' : '' ?>><?= e($ind['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4"><?= e((string)$company['description']) ?></textarea>
                    </div>
                    <div class="col-md-4"><label class="form-label">Website</label><input type="url" name="website" class="form-control" value="<?= e((string)$company['website']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e((string)$company['email']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e((string)$company['phone']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Location</label><input type="text" name="location" class="form-control" value="<?= e((string)$company['location']) ?>"></div>
                    <div class="col-md-4">
                        <label class="form-label">Company size</label>
                        <select name="size_range" class="form-select">
                            <?php foreach (['1-10','11-50','51-200','201-500','500+'] as $sz): ?>
                                <option value="<?= $sz ?>" <?= $company['size_range'] === $sz ? 'selected' : '' ?>><?= e($sz) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Founded year</label><input type="number" name="founded_year" class="form-control" value="<?= e((string)$company['founded_year']) ?>"></div>
                    <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= e((string)$company['address']) ?></textarea></div>
                    <div class="col-md-6"><label class="form-label">Logo</label><input type="file" name="logo" class="form-control" accept="image/*"></div>
                    <div class="col-md-6"><label class="form-label">Gallery images</label><input type="file" name="gallery[]" class="form-control" accept="image/*" multiple></div>
                </div>
                <button class="btn btn-primary mt-4" type="submit">Save profile</button>
            </form>

            <?php if ($images): ?>
                <div class="panel mb-4">
                    <h2 class="h5">Gallery</h2>
                    <div class="row g-2">
                        <?php foreach ($images as $img): ?>
                            <div class="col-md-3"><img src="<?= e(upload_url($img['image_path'])) ?>" class="img-fluid rounded" alt=""></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="panel">
                <div class="panel-header"><h2 class="h5 mb-0">Your opportunities</h2><a href="create_opportunity.php" class="small">Add new</a></div>
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead><tr><th>Title</th><th>Status</th><th>Apps</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($oppList as $o): ?>
                            <tr>
                                <td><?= e($o['title']) ?></td>
                                <td><span class="badge text-bg-secondary"><?= e($o['status']) ?></span></td>
                                <td><?= (int)$o['applications_count'] ?></td>
                                <td><a href="edit_opportunity.php?id=<?= (int)$o['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
