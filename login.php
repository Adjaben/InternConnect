<?php
/**
 * Login
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_for_role());
}

$errors = [];
$email = '';

if (is_post()) {
    require_csrf();
    $email = input_str('email');
    $password = $_POST['password'] ?? '';
    $result = login_user($email, $password);
    if ($result['success']) {
        flash('success', 'Welcome back!');
        redirect(dashboard_for_role($result['user']['role']));
    }
    $errors = $result['errors'];
}

$pageTitle = 'Login';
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
                        <div class="text-center mb-4">
                            <div class="auth-icon mb-3"><i class="bi bi-person-circle"></i></div>
                            <h1 class="h3 fw-bold">Welcome back</h1>
                            <p class="text-muted">Sign in to your InternLink account</p>
                        </div>
                        <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <form method="post" class="needs-validation" novalidate data-validate="auth">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="email">Email</label>
                                <input type="email" class="form-control form-control-lg" id="email" name="email" value="<?= e($email) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password">Password</label>
                                <input type="password" class="form-control form-control-lg" id="password" name="password" required minlength="8">
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                <a href="forgot_password.php" class="small">Forgot password?</a>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100">Login</button>
                        </form>
                        <p class="text-center mt-4 mb-0">Don't have an account? <a href="register.php">Register</a></p>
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
