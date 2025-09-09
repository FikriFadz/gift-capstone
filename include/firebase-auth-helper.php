<?php
// include/firebase-auth-helper.php
require_once __DIR__ . '/auth.php';

/**
 * Firebase-only authentication helper
 * No local DB, only Firebase Auth + Firestore
 */

function firebase_require_auth() {
    start_session_if_needed();

    if (basename($_SERVER['PHP_SELF']) === 'auth.php') {
        return;
    }

    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        header("Location: auth.php");
        exit;
    }
}

function current_user() {
    start_session_if_needed();

    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        return null;
    }

    return [
        'id' => $_SESSION['firebase_uid'] ?? null,
        'email' => $_SESSION['user_email'] ?? '',
        'name' => $_SESSION['user_name'] ?? '',
        'photo_url' => $_SESSION['photo_url'] ?? null,
        'email_verified' => $_SESSION['email_verified'] ?? false,
    ];
}

/**
 * Handle Firebase login (Google or Email/Password)
 */
function handle_firebase_login($idToken) {
    if (empty($idToken)) {
        return [false, "No ID token provided"];
    }

    try {
        $tokenParts = explode('.', $idToken);
        if (count($tokenParts) !== 3) {
            return [false, "Invalid token format"];
        }

        $decodedPayload = base64_decode(strtr($tokenParts[1], '-_', '+/'));
        $payload = json_decode($decodedPayload, true);

        if (!$payload) {
            return [false, "Invalid token payload"];
        }

        $email = $payload['email'] ?? null;
        $firebase_uid = $payload['sub'] ?? null;
        $name = $payload['name'] ?? ($email ? explode('@', $email)[0] : "User");
        $photo_url = $payload['picture'] ?? null;
        $email_verified = $payload['email_verified'] ?? false;

        if (!$email || !$firebase_uid) {
            return [false, "Missing email or UID"];
        }

        // Create session
        start_session_if_needed();
        $_SESSION['firebase_uid'] = $firebase_uid;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = $name;
        $_SESSION['photo_url'] = $photo_url;
        $_SESSION['email_verified'] = $email_verified;
        $_SESSION['logged_in'] = true;

        return [true, "Login successful"];
    } catch (Exception $e) {
        return [false, "Authentication failed: " . $e->getMessage()];
    }
}

function logout_user() {
    start_session_if_needed();
    session_unset();
    session_destroy();
}
