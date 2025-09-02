<?php
require_once __DIR__ . '/include/auth.php';
migrate();

$token = $_GET['token'] ?? '';
$message = null;
$swalTitle = null;
$flashType = null; // success | error | info
$done = false;
$isAjax = ($_SERVER['REQUEST_METHOD'] === 'POST') && (($_POST['ajax'] ?? '') === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $new = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if ($new !== $confirm) {
        $message = "Your passwords don’t match. Please re-enter them.";
        $swalTitle = 'Check your details';
        $flashType = 'error';
    } elseif (strlen($new) < 8) {
        $message = "Use at least 8 characters for your password.";
        $swalTitle = 'Password too short';
        $flashType = 'error';
    } else {
        [$ok, $msg] = reset_password($token, $new);
        $message = $msg;
        $done = $ok;
        $flashType = $ok ? 'success' : 'error';
        $swalTitle = $ok ? 'Password updated' : 'Couldn’t reset password';
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'ok' => (bool)$done,
            'message' => $message,
            'title' => $swalTitle,
            'redirect' => $done ? 'auth.php' : null,
        ]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html dir="ltr" lang="en-US">
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Reset Password | <?php echo htmlspecialchars(APP_NAME); ?></title>
    <link rel="stylesheet" href="css/bootstrap.css" type="text/css" />
    <link rel="stylesheet" href="style.css" type="text/css" />
    <link rel="stylesheet" href="css/dark.css" type="text/css" />
    <link rel="stylesheet" href="css/font-icons.css" type="text/css" />
    <link rel="stylesheet" href="css/animate.css" type="text/css" />
    <link rel="stylesheet" href="css/magnific-popup.css" type="text/css" />
    <link rel="stylesheet" href="css/custom.css" type="text/css" />
    <style>
        .bg-image{ position:absolute; inset:0; z-index:0; background: url('images/parallax/1.jpg') center center no-repeat; background-size: cover; }
        .bg-overlay{ position:absolute; inset:0; z-index:1; pointer-events:none; background: linear-gradient(135deg, rgba(17,24,39,.35), rgba(99,102,241,.25)); }
        .auth-card{ border-radius: 20px; border: 1px solid rgba(17,24,39,.06); background: #ffffff; box-shadow: 0 24px 48px rgba(2,8,23,.16); }
        .auth-card .card-body{ padding: 36px 40px; }
        .auth-input{ border-radius: 12px !important; padding: 12px 14px; border-color: #e5e7eb; }
        .auth-input:focus{ border-color:#6366f1; box-shadow: 0 0 0 .2rem rgba(99,102,241,.15); }
        .btn-modern.button{ border-radius: 9999px; border:0; background: linear-gradient(135deg,#111827,#374151); color:#fff; }
        .btn-modern.button:hover{ filter: brightness(1.05); box-shadow: 0 8px 18px rgba(17,24,39,.25); }
        .btn-ghost.button{ border-radius: 9999px; border:1px solid #e5e7eb; background: #fff; color:#111827; }
        .btn-ghost.button:hover{ background:#f9fafb; box-shadow: 0 6px 14px rgba(2,8,23,.08); }
        .foreground{ position:relative; z-index:2; }
        @media (max-width:576px){ .auth-card .card-body{ padding: 28px; } }
    </style>
</head>
<body class="stretched">
    <div id="wrapper" class="clearfix">
        <section id="content">
            <div class="content-wrap py-0">

                <div class="section p-0 m-0 h-100 position-absolute bg-image"></div>
                <div class="bg-overlay"></div>

                <div class="section bg-transparent min-vh-100 p-0 m-0 foreground">
                    <div class="vertical-middle">
                        <div class="container-fluid py-5 mx-auto">

                            <div class="card auth-card mx-auto border-0" style="max-width: 560px;">
                                <div class="card-body">
                                    <h3 class="mb-3">Reset Password</h3>
                                    <?php if (!$done): ?>
                                    <form class="mb-0" method="post" action="reset.php" autocomplete="on" id="reset-form">
                                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                                        <div class="mb-3">
                                            <label for="new-password" class="form-label">New Password</label>
                                            <input class="form-control not-dark auth-input" id="new-password" name="password" type="password" required />
                                        </div>
                                        <div class="mb-3">
                                            <label for="confirm-password" class="form-label">Confirm New Password</label>
                                            <input class="form-control not-dark auth-input" id="confirm-password" name="confirm_password" type="password" required />
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <button class="button btn-modern m-0" type="submit">Update Password</button>
                                            <a class="button btn-ghost m-0" href="auth.php">Back to Login</a>
                                        </div>
                                    </form>
                                    <?php else: ?>
                                        <a class="button btn-modern m-0" href="auth.php">Go to Login</a>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/plugins.min.js"></script>
    <script src="js/functions.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            <?php if ($message): ?>
                Swal.fire({
                    icon: '<?php echo $flashType ?: ($done ? 'success' : 'info'); ?>',
                    title: <?php echo json_encode($swalTitle ?: ($done ? 'Password updated' : 'Heads up')); ?>,
                    text: <?php echo json_encode($message); ?>,
                    confirmButtonText: 'OK',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'button btn-modern' }
                });
            <?php endif; ?>

            // Client-side validation + optional AJAX submit
            var form = document.getElementById('reset-form');
            if (form) {
                form.addEventListener('submit', function(e){
                    var pwd = document.getElementById('new-password').value;
                    var confirm = document.getElementById('confirm-password').value;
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
                    // Uncomment to use AJAX submission for smoother UX
                    // e.preventDefault();
                    // var submitBtn = form.querySelector('button[type="submit"]');
                    // var oldText = submitBtn.textContent; submitBtn.textContent = 'Updating…'; submitBtn.setAttribute('disabled', 'disabled');
                    // var fd = new FormData(form); fd.append('ajax','1');
                    // fetch('reset.php', { method: 'POST', body: fd })
                    //   .then(function(r){ return r.ok ? r.json() : Promise.reject(); })
                    //   .then(function(data){
                    //     Swal.fire({
                    //       icon: data && data.ok ? 'success' : 'error',
                    //       title: (data && data.title) || (data && data.ok ? 'Password updated' : 'Something went wrong'),
                    //       text: data && data.message ? data.message : '',
                    //       confirmButtonText: 'OK',
                    //       buttonsStyling: false,
                    //       customClass: { confirmButton: 'button btn-modern' }
                    //     }).then(function(){ if (data && data.ok && data.redirect) { window.location.href = data.redirect; } });
                    //   })
                    //   .catch(function(){
                    //     Swal.fire({
                    //       icon: 'error',
                    //       title: 'Network error',
                    //       text: 'We couldn’t send the request. Please try again.',
                    //       confirmButtonText: 'Retry',
                    //       buttonsStyling: false,
                    //       customClass: { confirmButton: 'button btn-modern' }
                    //     });
                    //   })
                    //   .finally(function(){ submitBtn.textContent = oldText; submitBtn.removeAttribute('disabled'); });
                });
            }
        });
    </script>
</body>
</html>
