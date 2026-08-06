<?php
/**
 * InternLink - Shared Page Header
 * Expects optional: $pageTitle, $pageDescription, $bodyClass, $extraCss
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

start_app_session();
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? 'Connect students and graduates to internship opportunities.';
$bodyClass = $bodyClass ?? '';
$extraCss = $extraCss ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
    <?php foreach ((array)$extraCss as $css): ?>
        <link href="<?= e(asset('css/' . $css)) ?>" rel="stylesheet">
    <?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php require __DIR__ . '/navbar.php'; ?>
<main class="main-content">
    <?php foreach (get_flashes() as $flash): ?>
        <div class="container mt-3">
            <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endforeach; ?>
