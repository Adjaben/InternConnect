<?php
/**
 * Register
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_for_role());
}

$errors = [];
$data = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'role' => 'student',
    'company_name' => '',
];

if (is_post()) {
    require_csrf();
    $data = [
        'first_name' => input_str('first_name'),
        'last_name' => input_str('last_name'),
        'email' => input_str('email'),
        'role' => input_str('role', 'student'),
        'company_name' => input_str('company_name'),
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
    ];
    $result = register_user($data);
    if ($result['success']) {
        flash('success', 'Account created! Please check your email to verify, then log in.');
        redirect('login.php');
    }
    $errors = $result['errors'];
}

$pageTitle = 'Register';
$extraCss = ['auth.css'];
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="auth-card card border-0 shadow-lg">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="auth-icon mb-3"><i class="bi bi-person-plus"></i></div>
                            <h1 class="h3 fw-bold">Create your account</h1>
                            <p class="text-muted">Join InternLink as a student or company</p>
                        </div>
                        <?php if ($errors): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <form method="post" class="needs-validation" novalidate id="registerForm">
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="first_name">First name</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" value="<?= e($data['first_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="last_name">Last name</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" value="<?= e($data['last_name']) ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="email">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= e($data['email']) ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">I am a</label>
                                    <div class="btn-group w-100" role="group">
                                        <input type="radio" class="btn-check" name="role" id="roleStudent" value="student" <?= $data['role'] === 'student' ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-primary" for="roleStudent">Student / Graduate</label>
                                        <input type="radio" class="btn-check" name="role" id="roleCompany" value="company" <?= $data['role'] === 'company' ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-primary" for="roleCompany">Company</label>
                                    </div>
                                </div>
                                <div class="col-12 company-field <?= $data['role'] === 'company' ? '' : 'd-none' ?>">
                                    <label class="form-label" for="company_name">Company name</label>
                                    <input type="text" class="form-control" id="company_name" name="company_name" value="<?= e($data['company_name']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="password">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="8">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="password_confirm">Confirm password</label>
                                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" required minlength="8">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100 mt-4">Create account</button>
                        </form>
                        <p class="text-center mt-4 mb-0">Already registered? <a href="login.php">Login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('input[name="role"]').forEach(el => {
    el.addEventListener('change', () => {
        document.querySelector('.company-field').classList.toggle('d-none', el.value !== 'company' || !el.checked);
        if (document.getElementById('roleCompany').checked) {
            document.querySelector('.company-field').classList.remove('d-none');
        } else {
            document.querySelector('.company-field').classList.add('d-none');
        }
    });
});
</script>
<?php
$extraJs = ['validation.js'];
require __DIR__ . '/includes/footer.php';
?>
