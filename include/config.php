<?php
// Basic configuration for database connection (Laragon defaults)

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'canvas');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application settings
define('APP_NAME', 'Canvas Auth');
define('APP_URL', '/canvas'); // Adjust if your virtual host differs

// Session settings
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
session_name('canvas_auth_sess');

// Mail settings (used by password reset). Update if you configure a mail server.
if (!defined('MAIL_FROM')) {
    define('MAIL_FROM', 'no-reply@localhost');
}
if (!defined('MAIL_FROM_NAME')) {
    define('MAIL_FROM_NAME', APP_NAME);
}
// Development mode: when true, we may log emails and show reset links locally
if (!defined('DEV_MODE')) {
    define('DEV_MODE', true);
}

?>
