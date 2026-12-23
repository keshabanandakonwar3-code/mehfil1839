
<?php
require_once __DIR__ . '/bootstrap.php';

$user  = current_user();
$flash = get_flash();

$cartCount = array_sum($_SESSION['cart'] ?? []);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">


    <title><?= e($page_title ?? "Assam's flavours") ?></title>
    <!-- Website Favicon -->
    <link rel="icon" type="image/png" href="https://freepngimg.com/download/drink/156734-tea-leaves-vector-green-free-transparent-image-hq.png">
    <link rel="shortcut icon" href="<?= url('assets/images/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= url('assets/images/favicon.png') ?>">

    <meta name="description" content="Discover authentic Assam tea and handmade pickles from independent sellers.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">

    <style>
        /* =========================================
           BREW & BRINE - VERDURE INSPIRED HEADER
        ========================================= */

        :root {
            --bb-header-green: #6e824d;
            --bb-header-dark: #303c29;
            --bb-header-cream: #f8f7f1;
            --bb-header-gold: #b99b5b;
        }

        .bb-site-header {
            position: sticky;
            top: 0;
            z-index: 1050;
            background: #fff;
            font-family: 'Jost', sans-serif;
        }

        /* TOP ANNOUNCEMENT BAR */

        .bb-topbar {
            min-height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px 15px;
            background: var(--bb-header-dark);
            color: #f7f5e9;
            text-align: center;
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        .bb-topbar i {
            margin-right: 8px;
            color: #d8c58d;
        }

        /* MAIN HEADER */

        .bb-main-header {
            background: rgba(255,255,255,.97);
            border-bottom: 1px solid #eeeee7;
            transition: box-shadow .3s ease;
        }

        .bb-main-header .container {
            min-height: 94px;
        }

        .bb-header-row {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            width: 100%;
            gap: 25px;
        }

        /* BRAND */

        .bb-header-logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--bb-header-dark) !important;
            text-decoration: none;
            width: fit-content;
        }

        .bb-logo-icon {
            width: 39px;
            height: 39px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--bb-header-green);
            font-size: 25px;
            transition: transform .6s ease;
        }

        .bb-header-logo:hover .bb-logo-icon {
            transform: rotate(35deg);
        }

        .bb-logo-text {
            display: flex;
            flex-direction: column;
            line-height: .85;
        }

        .bb-logo-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 34px;
            font-weight: 600;
            letter-spacing: -.8px;
            white-space: nowrap;
        }

        .bb-logo-name span {
            color: var(--bb-header-green);
            font-style: italic;
        }

        .bb-logo-tagline {
            margin-top: 8px;
            color: #898b7d;
            font-size: 8px;
            font-weight: 600;
            letter-spacing: 2.2px;
            text-transform: uppercase;
        }

        /* DESKTOP NAVIGATION */

        .bb-navigation {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 31px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .bb-navigation a {
            position: relative;
            display: inline-block;
            padding: 12px 0;
            color: #41463b;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.1px;
            text-transform: uppercase;
            transition: color .3s ease;
        }

        .bb-navigation a::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: 5px;
            width: 0;
            height: 1px;
            background: var(--bb-header-green);
            transition: width .3s ease;
        }

        .bb-navigation a:hover {
            color: var(--bb-header-green);
        }

        .bb-navigation a:hover::after {
            width: 100%;
        }

        /* HEADER ACTIONS */

        .bb-header-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 19px;
        }

        .bb-header-action {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--bb-header-dark);
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .7px;
            transition: color .3s ease;
            white-space: nowrap;
        }

        .bb-header-action:hover {
            color: var(--bb-header-green);
        }

        .bb-header-action i {
            font-size: 16px;
        }

        .bb-cart-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 50%;
            background: var(--bb-header-green);
            color: white;
            font-size: 9px;
        }

        .bb-seller-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 41px;
            padding: 0 18px;
            background: var(--bb-header-green);
            border: 1px solid var(--bb-header-green);
            color: white !important;
            text-decoration: none;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: all .3s ease;
        }

        .bb-seller-button:hover {
            background: var(--bb-header-dark);
            border-color: var(--bb-header-dark);
        }

        /* MOBILE TOGGLER */

        .bb-menu-toggle {
            display: none;
            width: 43px;
            height: 43px;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: 1px solid #e7e8df;
            color: var(--bb-header-dark);
            font-size: 19px;
        }

        /* MOBILE MENU */

        .bb-mobile-menu {
            border-top: 1px solid #eeeee7;
            background: #fff;
            padding: 12px 0 22px;
        }

        .bb-mobile-menu .bb-navigation {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 0;
        }

        .bb-mobile-menu .bb-navigation li {
            border-bottom: 1px solid #f0f0e9;
        }

        .bb-mobile-menu .bb-navigation a {
            display: block;
            padding: 13px 5px;
            font-size: 11px;
        }

        .bb-mobile-menu .bb-navigation a::after {
            display: none;
        }

        .bb-mobile-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
            padding: 18px 5px 0;
        }

        .bb-mobile-actions .bb-seller-button {
            flex: 1;
        }

        /* FLASH MESSAGE */

        .bb-flash-area {
            position: relative;
            z-index: 10;
        }

        /* RESPONSIVE */

        @media (max-width: 1199px) {
            .bb-header-row {
                gap: 15px;
            }

            .bb-navigation {
                gap: 20px;
            }

            .bb-header-actions {
                gap: 13px;
            }

            .bb-logo-name {
                font-size: 30px;
            }
        }

        @media (max-width: 991px) {
            .bb-main-header .container {
                min-height: 76px;
            }

            .bb-header-row {
                display: flex;
                justify-content: space-between;
            }

            .bb-desktop-navigation,
            .bb-desktop-actions {
                display: none !important;
            }

            .bb-menu-toggle {
                display: inline-flex;
            }

            .bb-logo-name {
                font-size: 32px;
            }
        }

        @media (max-width: 480px) {
            .bb-topbar {
                font-size: 8px;
                letter-spacing: 1px;
            }

            .bb-main-header .container {
                min-height: 70px;
            }

            .bb-logo-icon {
                width: 30px;
                font-size: 21px;
            }

            .bb-logo-name {
                font-size: 28px;
            }

            .bb-logo-tagline {
                font-size: 7px;
                letter-spacing: 1.5px;
            }
        }
    </style>
</head>

<body>

<!-- =========================================
     HEADER
========================================= -->

<header class="bb-site-header">

    <!-- ANNOUNCEMENT BAR -->
    <div class="bb-topbar">
        <span>
            <i class="fa-solid fa-leaf"></i>
            Assam tea, artisan pickles, honest flavours.
        </span>
    </div>

    <!-- MAIN NAVIGATION -->
    <div class="bb-main-header">

        <div class="container">

            <div class="bb-header-row">

                <!-- BRAND LOGO -->
                <a class="bb-header-logo" href="<?= url() ?>">

                    <span class="bb-logo-icon">
                        <i class="fa-solid fa-leaf"></i>
                    </span>

                    <span class="bb-logo-text">
                        <span class="bb-logo-name">
                            Assam's flavours
                        </span>

                        <span class="bb-logo-tagline">
                            The Taste of Assam
                        </span>
                    </span>

                </a>


                <!-- DESKTOP NAVIGATION -->
                <nav class="bb-desktop-navigation" aria-label="Main navigation">

                    <ul class="bb-navigation">

                        <li>
                            <a href="<?= url() ?>">Home</a>
                        </li>

                        <li>
                            <a href="<?= url('shop.php?category=tea') ?>">
                                Assam Tea
                            </a>
                        </li>

                        <li>
                            <a href="<?= url('shop.php?category=pickle') ?>">
                                Pickles
                            </a>
                        </li>

                        <li>
                            <a href="<?= url('contact.php') ?>">Contact Us</a>
                        </li>

                        <li>
                            <a href="<?= url('about.php') ?>">About Us</a>
                        </li>

                    </ul>

                </nav>


                <!-- DESKTOP ACTIONS -->
                <div class="bb-header-actions bb-desktop-actions">

                    <a href="<?= url('cart.php') ?>"
                       class="bb-header-action"
                       aria-label="Shopping cart">

                        <i class="fa-solid fa-bag-shopping"></i>

                        <span>Cart</span>

                        <span class="bb-cart-count">
                            <?= (int)$cartCount ?>
                        </span>

                    </a>


                    <?php if ($user): ?>

                        <a href="<?= url('account.php') ?>"
                           class="bb-header-action">

                            <i class="fa-regular fa-user"></i>
                            <span>My Account</span>

                        </a>

                        <?php if ($user['role'] === 'seller'): ?>

                            <a href="<?= url('seller/dashboard.php') ?>"
                               class="bb-seller-button">

                                Seller Studio

                            </a>

                        <?php endif; ?>

                        <a href="<?= url('logout.php') ?>"
                           class="bb-header-action"
                           aria-label="Logout">

                            <i class="fa-solid fa-arrow-right-from-bracket"></i>

                        </a>

                    <?php else: ?>

                        <a href="<?= url('login.php') ?>"
                           class="bb-header-action">

                            <i class="fa-regular fa-user"></i>
                            <span>Login</span>

                        </a>

                        <a href="<?= url('register.php') ?>"
                           class="bb-seller-button">

                            Join / Sell

                        </a>

                    <?php endif; ?>

                </div>


                <!-- MOBILE MENU BUTTON -->
                <button class="bb-menu-toggle"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#bbMobileMenu"
                        aria-controls="bbMobileMenu"
                        aria-expanded="false"
                        aria-label="Toggle navigation">

                    <i class="fa-solid fa-bars"></i>

                </button>

            </div>


            <!-- MOBILE MENU -->
            <div class="collapse bb-mobile-menu" id="bbMobileMenu">

                <nav aria-label="Mobile navigation">

                    <ul class="bb-navigation">

                        <li>
                            <a href="<?= url() ?>">Home</a>
                        </li>

                        <li>
                            <a href="<?= url('shop.php?category=tea') ?>">
                                Assam Tea
                            </a>
                        </li>

                        <li>
                            <a href="<?= url('shop.php?category=pickle') ?>">
                                Pickles
                            </a>
                        </li>

                        <li>
                            <a href="<?= url('contact.php') ?>">Contact Us</a>
                        </li>

                        <li>
                            <a href="<?= url('about.php') ?>">About Us</a>
                        </li>

                    </ul>

                </nav>


                <div class="bb-mobile-actions">

                    <a href="<?= url('cart.php') ?>"
                       class="bb-header-action">

                        <i class="fa-solid fa-bag-shopping"></i>
                        Cart (<?= (int)$cartCount ?>)

                    </a>


                    <?php if ($user): ?>

                        <a href="<?= url('account.php') ?>"
                           class="bb-header-action">

                            <i class="fa-regular fa-user"></i>
                            My Account

                        </a>

                        <?php if ($user['role'] === 'seller'): ?>

                            <a href="<?= url('seller/dashboard.php') ?>"
                               class="bb-seller-button">

                                Seller Studio

                            </a>

                        <?php endif; ?>

                        <a href="<?= url('logout.php') ?>"
                           class="bb-header-action">

                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            Logout

                        </a>

                    <?php else: ?>

                        <a href="<?= url('login.php') ?>"
                           class="bb-header-action">

                            <i class="fa-regular fa-user"></i>
                            Login

                        </a>

                        <a href="<?= url('register.php') ?>"
                           class="bb-seller-button">

                            Join / Sell

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</header>


<!-- =========================================
     FLASH MESSAGE
========================================= -->

<?php if ($flash): ?>

    <div class="container mt-3 bb-flash-area">

        <div class="alert alert-<?= e($flash[1]) ?> alert-dismissible fade show"
             role="alert">

            <?= e($flash[0]) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>

        </div>

    </div>

<?php endif; ?>


<main>
