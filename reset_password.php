<?php
/**
 * Reset Password
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$token = input_str('token');
$errors = [];

if ($token === '') {
    flash('error', 'Missing reset token.');
    redirect('forgot_password.php');
}

if (is_post()) {
    require_csrf();
    $token = input_str('token');
    $result = reset_password_with_token($token, $_POST['password'] ?? '', $_POST['password_confirm'] ?? '');
    if ($result['success']) {
        flash('success', 'Password updated. You can now log in.');
        redirect('login.php');
    }
    $errors = $result['errors'];
}

$pageTitle = 'Reset Password';
$extraCss = ['auth.css'];
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="auth-card card border-0 shadow-lg">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h3 fw-bold text-center mb-4">Set a new password</h1>
                        <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <form method="post" class="needs-validation" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="token" value="<?= e($token) ?>">
                            <div class="mb-3">
                                <label class="form-label" for="password">New password</label>
                                <input type="password" class="form-control form-control-lg" id="password" name="password" required minlength="8">
                            </div>
                            <div class="mb-4">
                                <label class="form-label" for="password_confirm">Confirm password</label>
                                <input type="password" class="form-control form-control-lg" id="password_confirm" name="password_confirm" required minlength="8">
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100">Update password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
$extraJs = ['validation.js'];
require __DIR__ . '/includes/footer.php';
?>
