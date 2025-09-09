<?php
require_once __DIR__ . '/include/auth.php';
require_once __DIR__ . '/include/firebase-auth-helper.php';

// migrate() is a no-op for Firebase-only setup but kept for compatibility
//migrate();

start_session_if_needed();

// NOTE: Do NOT require auth on this page (firebase_require_auth checks basename and will return)
firebase_require_auth();

$user = current_user();
$message = null;
$flashType = null; // success | error | info
$devResetToken = null; // no longer shown; email is sent
$lastAction = null; // which tab to show after POST
$swalTitle = null; // SweetAlert title
$isAjax = ($_SERVER['REQUEST_METHOD'] === 'POST') && (($_POST['ajax'] ?? '') === '1');

// Only handle Firebase-provided ID token -> create PHP session.
// All login/register/forgot flows are handled client-side with Firebase Auth + Firestore.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $lastAction = $action;

    if ($action === 'firebase_login') {
        $idToken = $_POST['idToken'] ?? '';
        if ($idToken) {
            [$ok, $msg] = handle_firebase_login($idToken);
            header('Content-Type: application/json');
            echo json_encode([
                'ok' => $ok,
                'message' => $msg,
                'redirect' => $ok ? 'index.php' : null
            ]);
            exit;
        } else {
            header('Content-Type: application/json', true, 400);
            echo json_encode(['ok' => false, 'message' => 'Missing ID token']);
            exit;
        }
    }

    // For any other POST action falling through (e.g., legacy), return helpful JSON
    if ($isAjax) {
        header('Content-Type: application/json', true, 400);
        echo json_encode(['ok' => false, 'message' => 'Use Firebase client-side flows for login/register/forgot.']);
        exit;
    } else {
        $message = "Use the client-side Firebase flows to login/register. (No local DB available.)";
        $flashType = 'error';
        $swalTitle = 'Action not available';
    }
}

$user = current_user();
if ($user) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html dir="ltr" lang="en-US">
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login / Register | <?php echo htmlspecialchars(APP_NAME); ?></title>

    <!-- Canvas/Theme Styles -->
    <link rel="stylesheet" href="css/bootstrap.css" type="text/css" />
    <link rel="stylesheet" href="style.css" type="text/css" />
    <link rel="stylesheet" href="css/dark.css" type="text/css" />
    <link rel="stylesheet" href="css/font-icons.css" type="text/css" />
    <link rel="stylesheet" href="css/animate.css" type="text/css" />
    <link rel="stylesheet" href="css/magnific-popup.css" type="text/css" />
    <link rel="stylesheet" href="css/custom.css" type="text/css" />

    <!-- Firebase SDK - Using your local files -->
    <script type="module" src="js/firebase/firebase-config.js"></script>
    <script type="module" src="js/firebase/firebase-auth.js"></script>

    <script type="module">
        // Import from your local Firebase files (your modules should export these names)
        import { auth, googleProvider, db, doc, setDoc, serverTimestamp } from './js/firebase/firebase-config.js';
        import { 
    signInWithEmailAndPassword,
    createUserWithEmailAndPassword,
    sendPasswordResetEmail,
    signInWithPopup,
    onAuthStateChanged,
    signOut,
    updateProfile,
    getIdToken
        } from './js/firebase/firebase-auth.js';

        // Expose globally for compatibility with older inline scripts
        window.firebaseAuth = auth;
        window.googleProvider = googleProvider;
        window.firebaseUtils = {
            signInWithEmailAndPassword,
            createUserWithEmailAndPassword,
            sendPasswordResetEmail,
            signInWithPopup,
            onAuthStateChanged,
            signOut,
            updateProfile,
            getIdToken,
            // Firestore helpers
            doc,
            setDoc,
            serverTimestamp
        };

        // When auth state becomes available while on auth.php, sync session automatically
        onAuthStateChanged(auth, (user) => {
            if (user && window.location.pathname.endsWith('auth.php')) {
                // Ensure Firestore profile exists, then send token to PHP backend
                // saveProfile will be defined later in non-module JS (we also call it from there)
                // But for safety, attempt minimal sync here:
                user.getIdToken().then((idToken) => {
                    fetch('auth.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=firebase_login&idToken=' + encodeURIComponent(idToken)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.ok && data.redirect) {
                            window.location.href = data.redirect;
                        }
                    })
                    .catch(error => {
                        console.error('Error syncing with PHP session:', error);
                    });
                });
            }
        });
    </script>

    <style>
        /* Modern minimal look */
        .bg-image{ position:absolute; inset:0; z-index:0; background: url('images/parallax/1.jpg') center center no-repeat; background-size: cover; }
        .bg-overlay{ position:absolute; inset:0; z-index:1; pointer-events:none; background: linear-gradient(135deg, rgba(17,24,39,.35), rgba(99,102,241,.25)); }
        .auth-card{
            border-radius: 20px; /* rounder corners */
            border: 1px solid rgba(17,24,39,.06);
            background: #ffffff; /* solid to avoid blurry/grey look */
            box-shadow: 0 24px 48px rgba(2,8,23,.16);
        }
        .auth-card .card-body{ padding: 36px 40px; }
        .auth-tabs .nav-link{
            border: 0; color: #6b7280; border-radius: 9999px; padding: 8px 16px; margin-right: 8px;
            transition: all .2s ease;
        }
        .auth-tabs .nav-link:hover{ color:#111827; background: rgba(17,24,39,.06); }
        .auth-tabs .nav-link.active{ color:#fff; background: linear-gradient(135deg,#6366f1,#8b5cf6); box-shadow: 0 8px 18px rgba(99,102,241,.35); }
        .auth-input{ border-radius: 12px !important; padding: 12px 14px; border-color: #e5e7eb; }
        .auth-input:focus{ border-color:#6366f1; box-shadow: 0 0 0 .2rem rgba(99,102,241,.15); }
        .btn-modern.button{ border-radius: 9999px; border:0; background: linear-gradient(135deg,#111827,#374151); color:#fff; }
        .btn-modern.button:hover{ filter: brightness(1.05); box-shadow: 0 8px 18px rgba(17,24,39,.25); }
        .btn-ghost.button{ border-radius: 9999px; border:1px solid #e5e7eb; background: #fff; color:#111827; }
        .btn-ghost.button:hover{ background:#f9fafb; box-shadow: 0 6px 14px rgba(2,8,23,.08); }
        .btn-google.button{
            border-radius: 9999px;
            border: 1px solid #e5e7eb;
            background: #fff;
            color: #374151;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            font-weight: 500;
            transition: all .2s ease;
        }
        .btn-google.button:hover{
            background: #f9fafb;
            box-shadow: 0 6px 14px rgba(2,8,23,.08);
            border-color: #d1d5db;
        }
        .link-muted{ color:#6b7280; }
        .link-muted:hover{ color:#111827; }
        .foreground{ position:relative; z-index:2; }
        @media (max-width:576px){ .auth-card .card-body{ padding: 28px; } }
    </style>
</head>
<body class="stretched">

    <div id="wrapper" class="clearfix">
        <section id="content">
            <div class="content-wrap py-0">

                <!-- Background Image Section -->
                <div class="section p-0 m-0 h-100 position-absolute bg-image"></div>
                <div class="bg-overlay"></div>

                <div class="section bg-transparent min-vh-100 p-0 m-0 foreground">
                    <div class="vertical-middle">
                        <div class="container-fluid py-5 mx-auto">

                            <!-- Logo Placeholder (intentionally empty in UI) -->
                            <div class="center" style="min-height: 10px;">
                                <!-- Place your logo here in the future
                                <img src="images/your-logo.png" alt="Your Logo" />
                                -->
                            </div>

                            <!-- Auth Card -->
                            <div class="card auth-card mx-auto border-0" style="max-width: 560px;">
                                <div class="card-body">
                                    <h3 class="mb-3">Welcome</h3>

                                    <!-- Tabs -->
                                    <ul class="nav nav-tabs auth-tabs mb-3" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link active" id="tab-login" type="button" role="tab" onclick="switchPane('login')">Login</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="tab-register" type="button" role="tab" onclick="switchPane('register')">Register</button>
                                        </li>
                                        <!-- Forgot tab intentionally hidden; accessible via link only -->
                                    </ul>

                                    <div class="tab-content">
                                        <!-- Login Pane -->
                                        <div class="tab-pane fade show active" id="pane-login" role="tabpanel" aria-labelledby="tab-login">

                                            <form class="mb-0" id="loginForm" autocomplete="on">
                                                <div class="mb-3">
                                                    <label for="login-email" class="form-label">Email</label>
                                                    <input type="email" id="login-email" name="email" class="form-control not-dark auth-input" required />
                                                </div>
                                                <div class="mb-3">
                                                    <label for="login-password" class="form-label">Password</label>
                                                    <input type="password" id="login-password" name="password" class="form-control not-dark auth-input" required />
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <button class="button btn-modern m-0" type="submit" id="loginBtn">Login</button>
                                                    <a class="link-muted" href="#" onclick="switchPane('forgot');return false;">Forgot Password?</a>
                                                </div>
                                            </form>
                                            <br>
                                            <!-- Google Sign In -->
                                            <button class="btn-google button w-100 mb-3" type="button" id="googleSignIn">
                                                <svg width="20" height="20" viewBox="0 0 24 24">
                                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                                                </svg>
                                                Continue with Google
                                            </button>
                                        </div>

                                        <!-- Register Pane -->
                                        <div class="tab-pane fade" id="pane-register" role="tabpanel" aria-labelledby="tab-register">

                                            <form class="mb-0" id="registerForm" autocomplete="on">
                                                <div class="mb-3">
                                                    <label for="register-email" class="form-label">Email Address</label>
                                                    <input type="email" id="register-email" name="email" class="form-control not-dark auth-input" required />
                                                </div>
                                                <div class="mb-3">
                                                    <label for="register-password" class="form-label">Choose Password</label>
                                                    <input type="password" id="register-password" name="password" class="form-control not-dark auth-input" required />
                                                    <small class="text-muted">Minimum 8 characters</small>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="register-confirm" class="form-label">Confirm Password</label>
                                                    <input type="password" id="register-confirm" name="confirm_password" class="form-control not-dark auth-input" required />
                                                </div>
                                                <button class="button btn-modern m-0" type="submit" id="registerBtn">Create Account</button>
                                            </form>
                                            <br>
                                            <!-- Google Sign In -->
                                            <button class="btn-google button w-100 mb-3" type="button" id="googleSignUpBtn">
                                                <svg width="20" height="20" viewBox="0 0 24 24">
                                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                                                </svg>
                                                Sign up with Google
                                            </button>
                                        </div>

                                        <!-- Forgot Pane -->
                                        <div class="tab-pane fade" id="pane-forgot" role="tabpanel">
                                            <form class="mb-0" id="forgotForm" autocomplete="on">
                                                <div class="mb-3">
                                                    <label for="forgot-email" class="form-label">Email</label>
                                                    <input type="email" id="forgot-email" name="email" class="form-control not-dark auth-input" required />
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <button class="button btn-modern m-0" type="submit" id="forgotBtn">Request Reset</button>
                                                    <a class="button btn-ghost m-0" href="#" onclick="switchPane('login');return false;">Back to Login</a>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="text-center dark mt-3"><small>&nbsp;</small></div>
                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>

    <!-- Scripts -->
    <script src="js/jquery.js"></script>
    <script src="js/plugins.min.js"></script>
    <script src="js/functions.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Tab switching function
        function switchPane(which) {
            const map = { login: 'pane-login', register: 'pane-register', forgot: 'pane-forgot' };
            const id = map[which] || 'pane-login';

            // Deactivate existing active tabs/panes
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('show', 'active'));
            document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));

            // Activate target
            const pane = document.getElementById(id);
            if (pane) pane.classList.add('show', 'active');
            const tab = document.getElementById('tab-' + which);
            if (tab) tab.classList.add('active');
        }

        // Show loading state
        function setButtonLoading(button, loading, originalText = null) {
            if (!button) return;
            if (loading) {
                button.dataset.originalText = button.textContent;
                button.textContent = 'Loading...';
                button.disabled = true;
            } else {
                button.textContent = originalText || button.dataset.originalText || 'Submit';
                button.disabled = false;
            }
        }

        // Show error/success messages
        function showMessage(type, title, text) {
            Swal.fire({
                icon: type,
                title: title,
                text: text,
                confirmButtonText: 'OK',
                buttonsStyling: false,
                customClass: { confirmButton: 'button btn-modern' }
            });
        }

        // Send Firebase ID token to PHP backend (and return a promise)
        function syncFirebaseWithPHP(user) {
            return user.getIdToken().then((idToken) => {
                console.log('Sending ID token to PHP backend...');
                return fetch('auth.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=firebase_login&idToken=' + encodeURIComponent(idToken)
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('PHP backend response:', data);
                    if (data.ok) {
                        return true;
                    } else {
                        throw new Error(data.message || 'Failed to sync with server');
                    }
                });
            });
        }

        // Wait for Firebase to load
        document.addEventListener('DOMContentLoaded', function() {
            // Check if Firebase is loaded
            const checkFirebase = setInterval(() => {
                if (window.firebaseAuth && window.firebaseUtils) {
                    clearInterval(checkFirebase);
                    initializeAuthHandlers();
                }
            }, 100);
        });

        function initializeAuthHandlers() {
            const {
                signInWithEmailAndPassword,
                createUserWithEmailAndPassword,
                sendPasswordResetEmail,
                signInWithPopup,
                updateProfile,
                // Firestore helpers
                doc,
                setDoc,
                serverTimestamp
            } = window.firebaseUtils;

            const auth = window.firebaseAuth;
            const googleProvider = window.googleProvider;

            // Helper to save/update user's Firestore profile
            async function saveUserProfileToFirestore(user, overrides = {}) {
                try {
                    if (!user || !user.uid) return;
                    // Build profile doc
                    const profile = {
                        uid: user.uid,
                        email: user.email || null,
                        name: overrides.name || user.displayName || (user.email ? user.email.split('@')[0] : 'User'),
                        photo_url: overrides.photo_url || user.photoURL || null,
                        email_verified: !!user.emailVerified,
                        updated_at: serverTimestamp ? serverTimestamp() : new Date().toISOString()
                    };
                    // Use provided doc/set helpers
                    if (typeof doc === 'function' && typeof setDoc === 'function') {
                        const userRef = doc(firestore, 'users', user.uid);
                        await setDoc(userRef, profile, { merge: true });
                    } else {
                        // If Firestore helpers aren't available, do nothing (but don't block)
                        console.warn('Firestore helpers not available; skipping profile save.');
                    }
                } catch (e) {
                    console.error('Failed to save profile to Firestore:', e);
                    // don't block login if profile save fails
                }
            }

            // Google Sign In handlers
            const googleBtn = document.getElementById('googleSignIn');
            if (googleBtn) {
                googleBtn.addEventListener('click', handleGoogleSignIn);
            }

            const googleSignUpBtn = document.getElementById('googleSignUpBtn');
            if (googleSignUpBtn) {
                googleSignUpBtn.addEventListener('click', handleGoogleSignIn);
            }

            async function handleGoogleSignIn(event) {
                const btn = event && event.currentTarget ? event.currentTarget : event.target || this;
                setButtonLoading(btn, true);
                try {
                    const result = await signInWithPopup(auth, googleProvider);
                    const user = result.user;
                    // Save profile to Firestore (merge)
                    await saveUserProfileToFirestore(user);
                    // Sync session with PHP
                    await syncFirebaseWithPHP(user);
                    showMessage('success', 'Welcome!', 'Successfully signed in with Google');
                    setTimeout(() => { window.location.href = 'index.php'; }, 900);
                } catch (error) {
                    console.error('Google sign-in error:', error);
                    let errorMessage = 'Failed to sign in with Google';
                    if (error && error.code === 'auth/popup-closed-by-user') {
                        errorMessage = 'Sign-in was cancelled';
                    } else if (error && error.code === 'auth/popup-blocked') {
                        errorMessage = 'Please allow popups for this site';
                    } else if (error && error.message) {
                        errorMessage = error.message;
                    }
                    showMessage('error', 'Sign-in Failed', errorMessage);
                } finally {
                    setButtonLoading(btn, false);
                }
            }

            // Email/Password Login
            document.getElementById('loginForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const btn = document.getElementById('loginBtn');
                const email = document.getElementById('login-email').value.trim();
                const password = document.getElementById('login-password').value;

                if (!email || !password) {
                    showMessage('error', 'Missing Information', 'Please fill in all fields');
                    return;
                }

                setButtonLoading(btn, true);

                signInWithEmailAndPassword(auth, email, password)
                    .then((userCredential) => {
                        // Sync profile existence (optional) and PHP session
                        return saveUserProfileToFirestore(userCredential.user)
                            .then(() => syncFirebaseWithPHP(userCredential.user));
                    })
                    .then(() => {
                        showMessage('success', 'Welcome Back!', 'Successfully signed in');
                        setTimeout(() => {
                            window.location.href = 'index.php';
                        }, 900);
                    })
                    .catch((error) => {
                        console.error('Login error:', error);
                        let errorMessage = 'Failed to sign in';
                        if (error && error.code === 'auth/user-not-found') {
                            errorMessage = 'No account found with this email';
                        } else if (error && error.code === 'auth/wrong-password') {
                            errorMessage = 'Incorrect password';
                        } else if (error && error.code === 'auth/invalid-email') {
                            errorMessage = 'Invalid email address';
                        } else if (error && error.code === 'auth/too-many-requests') {
                            errorMessage = 'Too many failed attempts. Please try again later';
                        } else if (error && error.message) {
                            errorMessage = error.message;
                        }
                        showMessage('error', 'Sign-in Failed', errorMessage);
                    })
                    .finally(() => {
                        setButtonLoading(btn, false);
                    });
            });

            // Email/Password Registration
            document.getElementById('registerForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const btn = document.getElementById('registerBtn');
                const email = document.getElementById('register-email').value.trim();
                const password = document.getElementById('register-password').value;
                const confirmPassword = document.getElementById('register-confirm').value;

                // Validation
                if (!email || !password || !confirmPassword) {
                    showMessage('error', 'Missing Information', 'Please fill in all fields');
                    return;
                }

                if (password !== confirmPassword) {
                    showMessage('error', 'Password Mismatch', 'Passwords do not match');
                    return;
                }

                if (password.length < 8) {
                    showMessage('error', 'Password Too Short', 'Password must be at least 8 characters');
                    return;
                }

                setButtonLoading(btn, true);

                createUserWithEmailAndPassword(auth, email, password)
                    .then(async (userCredential) => {
                        const user = userCredential.user;
                        // Set displayName if a name field exists in UI (we kept UI minimal; try to extract)
                        // If you want a name input, you can add it and read it here.
                        // Example: const name = document.getElementById('register-name')?.value || null;
                        const nameInput = document.getElementById('register-name');
                        const name = nameInput ? nameInput.value.trim() : (user.email ? user.email.split('@')[0] : 'User');

                        // Update Firebase Auth profile (displayName)
                        try {
                            await updateProfile(user, { displayName: name });
                        } catch (e) {
                            // not fatal
                            console.warn('updateProfile failed:', e);
                        }

                        // Save profile to Firestore
                        await saveUserProfileToFirestore(user, { name: name });

                        // Sync with PHP session
                        return syncFirebaseWithPHP(user);
                    })
                    .then(() => {
                        showMessage('success', 'Account Created!', 'Welcome to our platform');
                        setTimeout(() => {
                            window.location.href = 'index.php';
                        }, 900);
                    })
                    .catch((error) => {
                        console.error('Registration error:', error);
                        let errorMessage = 'Failed to create account';
                        if (error && error.code === 'auth/email-already-in-use') {
                            errorMessage = 'An account with this email already exists';
                        } else if (error && error.code === 'auth/invalid-email') {
                            errorMessage = 'Invalid email address';
                        } else if (error && error.code === 'auth/weak-password') {
                            errorMessage = 'Password is too weak';
                        } else if (error && error.message) {
                            errorMessage = error.message;
                        }
                        showMessage('error', 'Registration Failed', errorMessage);
                    })
                    .finally(() => {
                        setButtonLoading(btn, false);
                    });
            });

            // Forgot Password
            document.getElementById('forgotForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const btn = document.getElementById('forgotBtn');
                const email = document.getElementById('forgot-email').value.trim();

                if (!email) {
                    showMessage('error', 'Missing Email', 'Please enter your email address');
                    return;
                }

                setButtonLoading(btn, true);

                sendPasswordResetEmail(auth, email)
                    .then(() => {
                        showMessage('success', 'Reset Email Sent', 'Check your inbox for password reset instructions');
                        switchPane('login');
                    })
                    .catch((error) => {
                        console.error('Reset password error:', error);
                        let errorMessage = 'Failed to send reset email';
                        if (error && error.code === 'auth/user-not-found') {
                            errorMessage = 'No account found with this email';
                        } else if (error && error.code === 'auth/invalid-email') {
                            errorMessage = 'Invalid email address';
                        } else if (error && error.message) {
                            errorMessage = error.message;
                        }
                        showMessage('error', 'Reset Failed', errorMessage);
                    })
                    .finally(() => {
                        setButtonLoading(btn, false);
                    });
            });
        }
    </script>
</body>
</html>
