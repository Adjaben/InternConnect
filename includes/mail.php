<?php
/**
 * InternLink - Mail Helpers
 * Uses PHP mail() when MAIL_ENABLED; otherwise logs to a file in local/dev.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function send_mail(string $to, string $subject, string $htmlBody): bool
{
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
        'X-Mailer: PHP/' . phpversion(),
    ];

    if (!MAIL_ENABLED) {
        $logDir = ROOT_PATH . '/uploads/documents';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $entry = sprintf(
            "[%s] TO: %s | SUBJECT: %s\n%s\n\n",
            date('c'),
            $to,
            $subject,
            strip_tags($htmlBody)
        );
        file_put_contents($logDir . '/mail_log.txt', $entry, FILE_APPEND);
        return true;
    }

    return mail($to, $subject, $htmlBody, implode("\r\n", $headers));
}

function mail_template(string $title, string $content): string
{
    return '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f4f7fb;padding:24px;">'
        . '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;padding:28px;border:1px solid #e5eef8;">'
        . '<h2 style="color:#0d6efd;margin-top:0;">' . htmlspecialchars($title) . '</h2>'
        . $content
        . '<p style="color:#6c757d;font-size:13px;margin-top:28px;">&mdash; ' . htmlspecialchars(APP_NAME) . '</p>'
        . '</div></body></html>';
}

function send_verification_email(string $email, string $name, string $token): bool
{
    $link = rtrim(APP_URL, '/') . '/verify_email.php?token=' . urlencode($token);
    $body = mail_template(
        'Verify your email',
        '<p>Hi ' . htmlspecialchars($name) . ',</p>'
        . '<p>Welcome to InternLink. Please verify your email address:</p>'
        . '<p><a href="' . htmlspecialchars($link) . '" style="background:#0d6efd;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;">Verify Email</a></p>'
        . '<p>Or copy this link: ' . htmlspecialchars($link) . '</p>'
    );
    return send_mail($email, 'Verify your InternLink account', $body);
}

function send_password_reset_email(string $email, string $name, string $token): bool
{
    $link = rtrim(APP_URL, '/') . '/reset_password.php?token=' . urlencode($token);
    $body = mail_template(
        'Reset your password',
        '<p>Hi ' . htmlspecialchars($name) . ',</p>'
        . '<p>We received a request to reset your password. This link expires in '
        . RESET_TOKEN_EXPIRY_HOURS . ' hours.</p>'
        . '<p><a href="' . htmlspecialchars($link) . '" style="background:#0d6efd;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;">Reset Password</a></p>'
        . '<p>If you did not request this, you can ignore this email.</p>'
    );
    return send_mail($email, 'Reset your InternLink password', $body);
}
