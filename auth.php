<?php
require_once __DIR__ . '/include/auth.php';

// Ensure DB tables exist
migrate();

start_session_if_needed();
$message = null;
$flashType = null; // success | error | info
$devResetToken = null; // no longer shown; email is sent
$lastAction = null; // which tab to show after POST
$swalTitle = null; // SweetAlert title
$isAjax = ($_SERVER['REQUEST_METHOD'] === 'POST') && (($_POST['ajax'] ?? '') === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $lastAction = $action;
    if ($action === 'login') {
        [$ok, $msg] = attempt_login(trim($_POST['email'] ?? ''), $_POST['password'] ?? '');
        if ($ok) {
            header('Location: index.php');
            exit;
        }
        $message = $msg;
        $flashType = 'error';
        $swalTitle = 'Sign-in failed';
    } elseif ($action === 'register') {
        $pwd = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if ($pwd !== $confirm) {
            $message = "Your passwords don’t match. Please re-enter them.";
            $flashType = 'error';
            $swalTitle = 'Check your details';
        } elseif (strlen($pwd) < 8) {
            $message = "Use at least 8 characters for your password.";
            $flashType = 'error';
            $swalTitle = 'Password too short';
        } else {
            [$ok, $msg] = register_user(trim($_POST['email'] ?? ''), $pwd, trim($_POST['name'] ?? ''));
            $message = $msg;
            $flashType = $ok ? 'success' : 'error';
            $swalTitle = $ok ? 'Account created' : 'Couldn’t create account';
            if ($ok) { $lastAction = 'login'; }
        }
    } elseif ($action === 'forgot') {
        $ok = create_password_reset(trim($_POST['email'] ?? ''));
        $message = $ok ? "If that email is registered, we’ve sent password reset instructions to your inbox." : 'We couldn’t start a reset right now. Please try again.';
        $flashType = $ok ? 'success' : 'error';
        $swalTitle = $ok ? 'Check your inbox' : 'Something went wrong';
        if ($isAjax) {
            $devLink = $_SESSION['dev_reset_link'] ?? null;
            // Avoid double-popup on next full load when testing via AJAX
            if ($devLink) { unset($_SESSION['dev_reset_link']); }
            header('Content-Type: application/json');
            echo json_encode([
                'ok' => (bool)$ok,
                'message' => $message,
                'title' => $swalTitle,
                'devLink' => $devLink,
            ]);
            exit;
        }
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
                                            <form class="mb-0" action="auth.php" method="post" autocomplete="on">
                                                <input type="hidden" name="action" value="login" />
                                                <div class="mb-3">
                                                    <label for="login-email" class="form-label">Email</label>
                                                    <input type="email" id="login-email" name="email" class="form-control not-dark auth-input" required />
                                                </div>
                                                <div class="mb-3">
                                                    <label for="login-password" class="form-label">Password</label>
                                                    <input type="password" id="login-password" name="password" class="form-control not-dark auth-input" required />
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <button class="button btn-modern m-0" type="submit">Login</button>
                                                    <a class="link-muted" href="#" onclick="switchPane('forgot');return false;">Forgot Password?</a>
                                                </div>
                                            </form>
                                        </div>

                                        <!-- Register Pane -->
                                        <div class="tab-pane fade" id="pane-register" role="tabpanel" aria-labelledby="tab-register">
                                            <form class="mb-0" action="auth.php" method="post" autocomplete="on">
                                                <input type="hidden" name="action" value="register" />
                                                <div class="mb-3">
                                                    <label for="register-name" class="form-label">Name (optional)</label>
                                                    <input type="text" id="register-name" name="name" class="form-control not-dark auth-input" />
                                                </div>
                                                <div class="mb-3">
                                                    <label for="register-email" class="form-label">Email Address</label>
                                                    <input type="email" id="register-email" name="email" class="form-control not-dark auth-input" required />
                                                </div>
                                                <div class="mb-3">
                                                    <label for="register-password" class="form-label">Choose Password</label>
                                                    <input type="password" id="register-password" name="password" class="form-control not-dark auth-input" required />
                                                </div>
                                                <div class="mb-3">
                                                    <label for="register-confirm" class="form-label">Confirm Password</label>
                                                    <input type="password" id="register-confirm" name="confirm_password" class="form-control not-dark auth-input" required />
                                                </div>
                                                <button class="button btn-modern m-0" type="submit">Create Account</button>
                                            </form>
                                        </div>

                                        <!-- Forgot Pane -->
                                        <div class="tab-pane fade" id="pane-forgot" role="tabpanel">
                                            <form class="mb-0" action="auth.php" method="post" autocomplete="on">
                                                <input type="hidden" name="action" value="forgot" />
                                                <div class="mb-3">
                                                    <label for="forgot-email" class="form-label">Email</label>
                                                    <input type="email" id="forgot-email" name="email" class="form-control not-dark auth-input" required />
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <button class="button btn-modern m-0" type="submit">Request Reset</button>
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
        function switchPane(which){
            var map = { login: 'pane-login', register: 'pane-register', forgot: 'pane-forgot' };
            var id = map[which] || 'pane-login';
            // Deactivate existing active tabs/panes
            document.querySelectorAll('.tab-pane').forEach(function(p){ p.classList.remove('show','active'); });
            document.querySelectorAll('.nav-link').forEach(function(l){ l.classList.remove('active'); });
            // Activate target
            var pane = document.getElementById(id);
            if (pane){ pane.classList.add('show','active'); }
            var tab = document.getElementById('tab-' + which);
            if (tab){ tab.classList.add('active'); }
        }
        document.addEventListener('DOMContentLoaded', function(){
            <?php if ($message): ?>
                Swal.fire({
                    icon: '<?php echo $flashType ?: 'info'; ?>',
                    title: <?php echo json_encode($swalTitle ?: ($flashType === 'success' ? 'All set' : ($flashType === 'error' ? 'Let’s try that again' : 'Heads up'))); ?>,
                    text: <?php echo json_encode($message); ?>,
                    confirmButtonText: 'Continue',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'button btn-modern' }
                });
            <?php endif; ?>
            <?php if (!empty($_SESSION['dev_reset_link'])): ?>
                Swal.fire({
                    icon: 'info',
                    title: 'Development reset link',
                    html: '<a href="<?php echo htmlspecialchars($_SESSION['dev_reset_link']); ?>">Open reset link</a>',
                    confirmButtonText: 'OK',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'button btn-modern' }
                });
                <?php unset($_SESSION['dev_reset_link']); ?>
            <?php endif; ?>
            <?php if (!empty($lastAction) && in_array($lastAction, ['register','forgot','login'])): ?>
                switchPane('<?php echo $lastAction; ?>');
            <?php endif; ?>
            // Client-side validation for Register
            var regForm = document.querySelector('#pane-register form');
            if (regForm) {
                regForm.addEventListener('submit', function(e){
                    var pwd = document.getElementById('register-password').value;
                    var confirm = document.getElementById('register-confirm').value;
                    if (pwd !== confirm) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'error',
                            title: 'Check your details',
                            text: 'Your passwords don’t match. Please re-enter them.',
                            confirmButtonText: 'Try again',
                            buttonsStyling: false,
                            customClass: { confirmButton: 'button btn-modern' }
                        });
                        return false;
                    }
                    if (pwd.length < 8) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'error',
                            title: 'Password too short',
                            text: 'Use at least 8 characters for your password.',
                            confirmButtonText: 'Got it',
                            buttonsStyling: false,
                            customClass: { confirmButton: 'button btn-modern' }
                        });
                        return false;
                    }
                });
            }
            // AJAX Forgot Password flow
            var forgotForm = document.querySelector('#pane-forgot form');
            if (forgotForm) {
                forgotForm.addEventListener('submit', function(e){
                    e.preventDefault();
                    var email = document.getElementById('forgot-email').value.trim();
                    var submitBtn = forgotForm.querySelector('button[type="submit"]');
                    var backBtn = forgotForm.querySelector('a.button');
                    // Basic email check
                    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                        Swal.fire({
                            icon: 'error',
                            title: 'One more thing',
                            text: 'Please enter a valid email address.',
                            confirmButtonText: 'Okay',
                            buttonsStyling: false,
                            customClass: { confirmButton: 'button btn-modern' }
                        });
                        return false;
                    }
                    // Loading state
                    var oldText = submitBtn.textContent;
                    submitBtn.textContent = 'Sending…';
                    submitBtn.setAttribute('disabled', 'disabled');
                    if (backBtn) backBtn.setAttribute('disabled', 'disabled');
                    var fd = new FormData(forgotForm);
                    fd.append('ajax', '1');
                    fetch('auth.php', { method: 'POST', body: fd })
                        .then(function(r){ return r.ok ? r.json() : Promise.reject(); })
                        .then(function(data){
                            var hasDev = data && data.devLink;
                            Swal.fire({
                                icon: data && data.ok ? 'success' : 'error',
                                title: (data && data.title) || (data && data.ok ? 'Check your inbox' : 'Something went wrong'),
                                html: hasDev ? ('<p>' + (data.message || '') + '</p><p><a href="' + data.devLink + '">Open reset link</a></p>') : (data && data.message ? data.message : ''),
                                confirmButtonText: 'OK',
                                buttonsStyling: false,
                                customClass: { confirmButton: 'button btn-modern' }
                            }).then(function(){
                                if (data && data.ok) { switchPane('login'); }
                            });
                        })
                        .catch(function(){
                            Swal.fire({
                                icon: 'error',
                                title: 'Network error',
                                text: 'We couldn’t send the request. Please try again.',
                                confirmButtonText: 'Retry',
                                buttonsStyling: false,
                                customClass: { confirmButton: 'button btn-modern' }
                            });
                        })
                        .finally(function(){
                            submitBtn.textContent = oldText;
                            submitBtn.removeAttribute('disabled');
                            if (backBtn) backBtn.removeAttribute('disabled');
                        });
                });
            }
        });
    </script>
</body>
</html>
