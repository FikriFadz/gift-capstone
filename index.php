<?php
require_once __DIR__ . '/include/auth.php';
require_once __DIR__ . '/include/firebase-auth-helper.php';

// No need for migrate()
// Just enforce Firebase session-based auth
firebase_require_auth();

?>
<!DOCTYPE html>
<html dir="ltr" lang="en-US">
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Shop | <?php echo htmlspecialchars(APP_NAME); ?></title>
    <!-- Base CSS (kept minimal, no demo deps) -->
    <link rel="stylesheet" href="css/bootstrap.css" type="text/css" />
    <link rel="stylesheet" href="style.css" type="text/css" />
    <link rel="stylesheet" href="css/dark.css" type="text/css" />
    <link rel="stylesheet" href="css/font-icons.css" type="text/css" />
    <link rel="stylesheet" href="css/animate.css" type="text/css" />
    <link rel="stylesheet" href="css/magnific-popup.css" type="text/css" />
    <link rel="stylesheet" href="css/custom.css" type="text/css" />
    <link rel="stylesheet" href="css/index.css" type="text/css" />
    <style>
        /* Lightweight, standalone shop page without demo assets */
        .topbar{ background:#a3a5a7; color:#111; font-size:14px; }
        .topbar .container{ display:flex; justify-content:space-between; align-items:center; padding:8px 12px; }
        .header{ background:#fff; border-bottom:1px solid #e5e7eb; }
        .header .container{ display:flex; align-items:center; justify-content:space-between; padding:14px 12px; }
        .brand{ font-weight:700; font-size:20px; color:#111827; text-decoration:none; }
        .nav-actions a.button{ display:inline-block; background:#111827; color:#fff; border-radius:9999px; padding:8px 14px; text-decoration:none; }
        .hero{ position:relative; min-height: 420px; display:flex; align-items:center; }
        .hero::before{ content:""; position:absolute; inset:0; background:url('images/parallax/1.jpg') center center / cover no-repeat; filter: none; }
        .hero::after{ content:""; position:absolute; inset:0; background:linear-gradient(135deg, rgba(17,24,39,.35), rgba(99,102,241,.25)); }
        .hero .container{ position:relative; z-index:2; color:#fff; text-align:center; }
        .hero h1{ font-size:40px; margin:0 0 10px; }
        .hero p{ opacity:.95; }
        .categories{ padding:40px 0; }
        .cat-grid{ display:grid; grid-template-columns:repeat(12,1fr); gap:16px; }
        .tile{ position:relative; border-radius:16px; overflow:hidden; min-height:200px; background:#f3f4f6; display:flex; align-items:center; justify-content:center; }
        .tile.lg{ grid-column: span 7; }
        .tile.sm{ grid-column: span 5; }
        @media (max-width: 992px){ .tile.lg, .tile.sm{ grid-column: span 12; } }
        .tile .overlay{ position:absolute; inset:0; background:linear-gradient(180deg, rgba(0,0,0,.25), rgba(0,0,0,.35)); }
        .tile .label{ position:relative; z-index:2; color:#fff; font-weight:600; font-size:22px; }
        .tile.img-1{ background:url('images/parallax/2.jpg') center/cover no-repeat; }
        .tile.img-2{ background:url('images/parallax/3.jpg') center/cover no-repeat; }
        .tile.img-3{ background:url('images/parallax/4.jpg') center/cover no-repeat; }
        .footer{ background:#fff; border-top:1px solid #e5e7eb; padding:18px 0; color:#6b7280; font-size:14px; }
    </style>
    <?php $user = current_user(); ?>
    </head>

<body class="stretched">

    <div id="wrapper" class="clearfix">

        <!-- Topbar -->
        <div class="topbar">
            <div class="container">
                <div><strong>Free shipping</strong> on orders above $99</div>
                <div></div>
            </div>
        </div>

        <!-- Header -->
        <div class="header">
            <div class="container">
                <a href="index.php" class="brand"><?php echo htmlspecialchars(APP_NAME); ?></a>
                <div class="nav-actions">
                    <a class="button" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
        
        <div class="navbar-basic">
            <ul>
                <li><a href="#">Home</a></li>
                <li><a href="#">Earn Points</a></li>
                <li><a href="#">Redeem Offers</a></li>
                <li><a href="#">My Vouchers</a></li>
                <li><a href="#">History</a></li>
                <li><a href="#">Profile</a></li>
            </ul>
        </div>

        <!-- Hero -->
        <section class="hero">
            <div class="container">
                <h1>Discover your style</h1>
                <p>Fresh arrivals, curated picks, and everyday essentials.</p>
            </div>
        </section>

        <!-- Categories -->
        <section class="categories">
            <div class="container">
                <div class="fancy-title title-border title-center mb-4">
                    <h4>Shop popular categories</h4>
                </div>
                <div class="cat-grid">
                    <a class="tile lg img-1" href="#">
                        <span class="overlay"></span>
                        <span class="label">Men</span>
                    </a>
                    <a class="tile sm img-2" href="#">
                        <span class="overlay"></span>
                        <span class="label">Women</span>
                    </a>
                    <a class="tile sm img-3" href="#" style="grid-column: span 12; min-height: 180px;">
                        <span class="overlay"></span>
                        <span class="label">Accessories</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <div class="footer">
            <div class="container" style="display:flex;justify-content:space-between;align-items:center;">
                <div>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(APP_NAME); ?>. All rights reserved.</div>
                <div></div>
            </div>
        </div>

    </div>

    <!-- Base JS (no demo deps) -->
    <script src="js/jquery.js"></script>
    <script src="js/plugins.min.js"></script>
    <script src="js/functions.js"></script>
</body>
</html>
