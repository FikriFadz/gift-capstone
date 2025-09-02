<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

function start_session_if_needed() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function current_user() {
    start_session_if_needed();
    if (!empty($_SESSION['user_id'])) {
        $stmt = db()->prepare('SELECT id, email, name, created_at FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
    return null;
}

function require_auth() {
    if (!current_user()) {
        header('Location: auth.php');
        exit;
    }
}

function register_user(string $email, string $password, ?string $name = null): array {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Invalid email address'];
    }
    if (strlen($password) < 6) {
        return [false, 'Password must be at least 6 characters'];
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = db()->prepare('INSERT INTO users(email, password_hash, name) VALUES(?,?,?)');
        $stmt->execute([$email, $hash, $name]);
        return [true, 'Registration successful. You can log in now.'];
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return [false, 'Email already registered'];
        }
        return [false, 'Registration failed'];
    }
}

function attempt_login(string $email, string $password): array {
    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($password, $row['password_hash'])) {
        return [false, 'Invalid credentials'];
    }
    start_session_if_needed();
    $_SESSION['user_id'] = (int)$row['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return [true, 'Logged in'];
}

function logout() {
    start_session_if_needed();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

function app_base_url(): string {
    // Try to build absolute base URL; fallback to APP_URL
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = rtrim(APP_URL, '/');
    return $scheme . '://' . $host . $base;
}

function create_password_reset(string $email): bool {
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) return true; // Do not reveal user existence
    $token = bin2hex(random_bytes(32));
    $expires = (new DateTime('+1 hour'))->format('Y-m-d H:i:s');
    $ins = db()->prepare('INSERT INTO password_resets(user_id, token, expires_at) VALUES(?,?,?)');
    $ins->execute([$user['id'], $token, $expires]);
    // Send reset email with link
    $link = app_base_url() . '/reset.php?token=' . urlencode($token);
    $subject = 'Password Reset Instructions';
    $html = '<p>We received a request to reset your password.</p>' .
        '<p>Click the link below to set a new password (valid for 1 hour):</p>' .
        '<p><a href="' . htmlspecialchars($link) . '">' . htmlspecialchars($link) . '</a></p>' .
        '<p>If you did not request this, you can safely ignore this email.</p>';
    $text = "We received a request to reset your password.\n\n" .
        "Open this link (valid for 1 hour): \n$link\n\n" .
        "If you did not request this, you can ignore this email.";
    $sent = send_mail($email, $subject, $html, $text);
    if (defined('DEV_MODE') && DEV_MODE) {
        // Always surface the dev link locally for quick testing, regardless of mail() outcome
        $_SESSION['dev_reset_link'] = $link;
    }
    return true;
}

function reset_password(string $token, string $newPassword): array {
    if (strlen($newPassword) < 6) {
        return [false, 'Password must be at least 6 characters'];
    }
    $stmt = db()->prepare('SELECT pr.id, pr.user_id, pr.expires_at FROM password_resets pr WHERE token = ?');
    $stmt->execute([$token]);
    $pr = $stmt->fetch();
    if (!$pr) return [false, 'Invalid token'];
    if (new DateTime($pr['expires_at']) < new DateTime()) {
        return [false, 'Token expired'];
    }
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    db()->beginTransaction();
    try {
        $up = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $up->execute([$hash, $pr['user_id']]);
        $del = db()->prepare('DELETE FROM password_resets WHERE id = ?');
        $del->execute([$pr['id']]);
        db()->commit();
        return [true, 'Password updated. You can log in now.'];
    } catch (Throwable $e) {
        db()->rollBack();
        return [false, 'Could not reset password'];
    }
}

?>
