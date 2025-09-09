<?php
require_once __DIR__ . '/include/auth.php';
require_once __DIR__ . '/include/firebase-auth-helper.php';

logout_user(); // ✅ correct function name
header('Location: auth.php');
exit;
