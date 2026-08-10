<?php
/**
 * InternLink - Application Configuration
 * Central settings for database, paths, sessions, and mail.
 */

declare(strict_types=1);

// Environment
define('APP_NAME', 'InternLink');
define('APP_ENV', 'local'); // local | production
define('APP_DEBUG', true);
define('APP_URL', 'http://localhost:8000');
define('APP_VERSION', '1.0.0');

// Database
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'internlink');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('ASSETS_URL', APP_URL . '/assets');

// Upload limits (bytes)
define('MAX_PROFILE_PHOTO_SIZE', 2 * 1024 * 1024);
define('MAX_DOCUMENT_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('ALLOWED_DOC_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
]);

// Session
define('SESSION_NAME', 'internlink_session');
define('SESSION_LIFETIME', 60 * 60 * 8); // 8 hours
define('CSRF_TOKEN_NAME', '_csrf_token');

// Auth / security
define('PASSWORD_MIN_LENGTH', 8);
define('RESET_TOKEN_EXPIRY_HOURS', 2);
define('EMAIL_VERIFY_EXPIRY_HOURS', 24);

// Mail (configure for production SMTP)
define('MAIL_FROM', 'noreply@internlink.com');
define('MAIL_FROM_NAME', APP_NAME);
define('MAIL_ENABLED', false); // set true when SMTP is configured

// Recommendation weights (must sum ~1.0)
define('REC_WEIGHT_SKILLS', 0.30);
define('REC_WEIGHT_EDUCATION', 0.15);
define('REC_WEIGHT_EXPERIENCE', 0.10);
define('REC_WEIGHT_LOCATION', 0.15);
define('REC_WEIGHT_INTERESTS', 0.15);
define('REC_WEIGHT_HISTORY', 0.15);

// FYEI (Credit Facility) — PRD role codes
define('FYEI_ROLE_SUPER_ADMIN', 'super_admin');
define('FYEI_ROLE_PROJECT_ANALYST', 'project_analyst');
define('FYEI_ROLE_CREDIT_ANALYST', 'credit_analyst');
define('FYEI_SLA_AGING_DAYS_DEFAULT', 10);
define('FYEI_EVAL_PASS_SCORE', 45);

// Timezone
date_default_timezone_set('Africa/Accra');

// Error reporting
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}
