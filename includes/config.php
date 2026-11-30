<?php
// ============================================
// ONYX GYM — Configuration
// Edit these if your MySQL login is different.
// XAMPP default: user "root", no password.
// ============================================

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'onyx_gym');
define('DB_USER', 'root');
define('DB_PASS', '');

// Full PDO connection string (built from the values above)
define('DB_DSN', 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4');

// Time zone used for every date shown on the site
define('APP_TIMEZONE', 'Asia/Manila');

// Brand + links used in emails and receipts
define('APP_NAME', 'ONYX GYM');
// Full address of the site, used in links inside emails. Leave '' to detect it automatically.
define('APP_URL', '');

// Secret used to sign member QR codes. Change it to any long random text before going live.
define('APP_SECRET', 'onyx-gym-change-this-secret-7f3a9c2e1b');

// --------------------------------------------
// Email (optional)
// Every email is always saved in Admin → Email Outbox.
// Fill SMTP_HOST to ALSO really send them, e.g. Gmail:
//   SMTP_HOST 'smtp.gmail.com', SMTP_PORT 587, SMTP_USER 'you@gmail.com',
//   SMTP_PASS '<16-character app password>' (Google Account → Security → App passwords)
// --------------------------------------------
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('MAIL_FROM', 'no-reply@onyxgym.ph');
define('MAIL_FROM_NAME', 'ONYX GYM');
