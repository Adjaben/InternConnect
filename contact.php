<?php
/**
 * Contact
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$sent = false;
if (is_post()) {
    require_csrf();
    $name = input_str('name');
    $email = input_str('email');
    $message = input_str('message');
    if ($name && is_valid_email($email) && $message) {
        send_mail(MAIL_FROM, 'Contact form: ' . $name, '<p>From: ' . e($email) . '</p><p>' . nl2br(e($message)) . '</p>');
        $sent = true;
        flash('success', 'Thanks! We received your message.');
        redirect('contact.php');
    }
    flash('error', 'Please fill in all fields with a valid email.');
}

$pageTitle = 'Contact';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container py-5">
        <h1 class="fw-bold mb-2">Contact us</h1>
        <p class="lead text-muted mb-0">Questions, feedback, or partnership ideas — we’d love to hear from you.</p>
    </div>
</section>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <form method="post" class="card border-0 shadow-sm rounded-4 p-4">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="name">Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="message">Message</label>
                        <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Send message</button>
                </form>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
