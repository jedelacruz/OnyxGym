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
