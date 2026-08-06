<?php
/**
 * Email Verification
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

$token = input_str('token');
if ($token === '') {
    flash('error', 'Missing verification token.');
    redirect('login.php');
}

if (verify_email_token($token)) {
    flash('success', 'Email verified successfully. You can now log in.');
} else {
    flash('error', 'Invalid or already used verification link.');
}
redirect('login.php');
