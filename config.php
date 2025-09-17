<?php
// Application configuration
define('SITE_NAME', 'FreelanceHub');
define('SITE_URL', 'http://localhost/upwork-clone');
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Email configuration (for future use)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-password');

// Pagination settings
define('JOBS_PER_PAGE', 10);
define('PROPOSALS_PER_PAGE', 5);
define('MESSAGES_PER_PAGE', 20);

// Payment settings (for future integration)
define('COMMISSION_RATE', 0.10); // 10% commission
define('CURRENCY', 'USD');
define('CURRENCY_SYMBOL', '$');

// Security settings
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

// File upload settings
$allowed_image_types = array('jpg', 'jpeg', 'png', 'gif');
$allowed_document_types = array('pdf', 'doc', 'docx', 'txt');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');
?>
