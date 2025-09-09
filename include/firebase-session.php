<?php
// include/firebase-session.php

session_start();

// Handle JSON requests
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

header('Content-Type: application/json');

if ($action === 'login') {
    // User has signed in with Firebase
    $idToken = $input['idToken'] ?? '';
    $user = $input['user'] ?? [];
    
    if ($idToken && !empty($user)) {
        // In a production app, you should verify the ID token with Firebase Admin SDK
        // For now, we'll trust the client-side authentication
        
        // Store user data in PHP session
        $_SESSION['firebase_user'] = [
            'uid' => $user['uid'],
            'email' => $user['email'],
            'displayName' => $user['displayName'],
            'photoURL' => $user['photoURL'],
            'emailVerified' => $user['emailVerified'],
            'loginTime' => time()
        ];
        
        $_SESSION['authenticated'] = true;
        $_SESSION['auth_method'] = 'firebase';
        
        echo json_encode([
            'success' => true,
            'message' => 'Session created successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid user data'
        ]);
    }
} elseif ($action === 'logout') {
    // Clear the session
    unset($_SESSION['firebase_user']);
    unset($_SESSION['authenticated']);
    unset($_SESSION['auth_method']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Session cleared successfully'
    ]);
} elseif ($action === 'check') {
    // Check if user is authenticated
    $isAuthenticated = isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
    $user = $_SESSION['firebase_user'] ?? null;
    
    echo json_encode([
        'authenticated' => $isAuthenticated,
        'user' => $user
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid action'
    ]);
}
?>