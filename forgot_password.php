<?php
/**
 * Forgot Password
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$message = null;
$errors = [];

if (is_post()) {
    require_csrf();
    $result = request_password_reset(input_str('email'));
    if ($result['success']) {
        $message = $result['message'];
    } else {
        $errors = $result['errors'];
    }
}

$pageTitle = 'Forgot Password';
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
                        <h1 class="h3 fw-bold text-center mb-2">Forgot password?</h1>
                        <p class="text-muted text-center mb-4">Enter your email and we'll send a reset link.</p>
                        <?php if ($message): ?>
                            <div class="alert alert-success"><?= e($message) ?></div>
                        <?php endif; ?>
                        <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="email">Email</label>
                                <input type="email" class="form-control form-control-lg" id="email" name="email" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100">Send reset link</button>
                        </form>
                        <p class="text-center mt-4 mb-0"><a href="login.php">Back to login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
