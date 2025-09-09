<?php
// include/auth.php

// App configuration
define('APP_NAME', 'gift-capstone'); // Your app name
define('APP_ENV', 'development');   // Change to 'production' when live

/**
 * Start session if not already started
 */
function start_session_if_needed() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
