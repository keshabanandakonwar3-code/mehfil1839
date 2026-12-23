
<?php
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'Assam flavours | Authentic Assam Tea & Pickles';

$stmt = $db->prepare("
    SELECT p.*, u.name AS seller_name
    FROM products p
    JOIN users u ON u.id = p.seller_id
    WHERE p.status = 'active'
      AND p.stock > 0
    ORDER BY p.created_at DESC
    LIMIT 4
");

$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$contactStatus = '';
$contactStatusType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['bb_contact_form'] ?? '') === '1') {
    csrf_check();

    // Honeypot field: bots should leave this empty.
    if (!empty($_POST['website'] ?? '')) {
        $contactStatus = 'Thank you. Your message has been received.';
    } else {
        $name = trim((string)($_POST['contact_name'] ?? ''));
        $email = trim((string)($_POST['contact_email'] ?? ''));
        $phone = trim((string)($_POST['contact_phone'] ?? ''));
        $subject = trim((string)($_POST['contact_subject'] ?? ''));
        $message = trim((string)($_POST['contact_message'] ?? ''));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
            $contactStatus = 'Please enter your name, a valid email address and your message.';
            $contactStatusType = 'danger';
        } elseif (mb_strlen($name) > 100 || mb_strlen($email) > 190 || mb_strlen($phone) > 30 || mb_strlen($subject) > 150 || mb_strlen($message) > 5000) {
            $contactStatus = 'Some fields are too long. Please shorten your message and try again.';
            $contactStatusType = 'danger';
        } else {
            $to = 'arshad@gmail.com';
            $mailSubject = 'Assam flavours website enquiry: ' . ($subject !== '' ? $subject : 'New contact message');
            $mailBody = "A new message was submitted through the Assam flavours website.\n\n"
                . "Name: {$name}\nEmail: {$email}\nPhone: {$phone}\nSubject: {$subject}\n\nMessage:\n{$message}\n";
            $safeReplyEmail = str_replace(["\r", "\n"], '', $email);
            $headers = "From: Assam flavours Website <no-reply@" . preg_replace('/[^a-z0-9.-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) . ">\r\n"
                . "Reply-To: {$safeReplyEmail}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n";

            if (function_exists('mail') && @mail($to, $mailSubject, $mailBody, $headers)) {
                $contactStatus = 'Thank you! Your message has been sent. We will get back to you soon.';
            } else {
                $contactStatus = 'Your message could not be sent right now. Please email arshad@gmail.com or call 9876543210.';
                $contactStatusType = 'danger';
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<link rel="icon" type="image/png" href="https://freepngimg.com/download/drink/156734-tea-leaves-vector-green-free-transparent-image-hq.png">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Jost:wght@300;400;500;600;700&display=swap');

/* =========================================
   BREW & BRINE - HOMEPAGE
========================================= */

.bb-home {
    --cream: #f6f5ef;
    --green: #6e824d;
    --dark: #303c29;
    --gold: #b99b5b;
    --text: #34382e;
    --muted: #858579;
    background: var(--cream);
    color: var(--text);
    font-family: 'Jost', sans-serif;
    overflow: hidden;
}

.bb-home *,
.bb-home *::before,
.bb-home *::after {
    box-sizing: border-box;
}

.bb-home a {
    text-decoration: none;
}

.bb-home h1,
.bb-home h2,
.bb-home h3 {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-weight: 500;
}

.bb-home em {
    font-style: italic;
    font-weight: 400;
}

/* Common */

.bb-kicker {
    display: inline-block;
    color: var(--green);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
}

.bb-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 20px;
    padding: 15px 24px;
    min-height: 50px;
    background: var(--green);
    color: white !important;
    border: 1px solid var(--green);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
    transition: .3s ease;
}

.bb-button:hover {
    background: var(--dark);
    border-color: var(--dark);
    color: white !important;
}

.bb-button span {
    font-size: 18px;
    transition: transform .3s ease;
}

.bb-button:hover span {
    transform: translateX(5px);
}

.bb-button-outline {
    background: transparent;
    border-color: rgba(255,255,255,.8);
}

.bb-button-outline:hover {
    background: white;
    color: var(--dark) !important;
}

.bb-section-heading {
    max-width: 680px;
    margin: 0 auto 55px;
    text-align: center;
}

.bb-section-heading h2 {
    color: var(--dark);
    font-size: clamp(40px, 5vw, 62px);
    line-height: 1.05;
    margin: 16px 0;
}

.bb-section-heading h2 em {
    color: var(--green);
}

.bb-section-heading p {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.9;
}

/* =========================================
   HERO SLIDER
========================================= */

.bb-hero {
    height: 720px;
    min-height: 620px;
    max-height: 850px;
    position: relative;
    background: #283522;
    overflow: hidden;
}

.bb-slide {
    position: absolute;
    inset: 0;
    visibility: hidden;
    opacity: 0;
    transition: opacity 1s ease, visibility 1s ease;
}

.bb-slide.active {
    visibility: visible;
    opacity: 1;
    z-index: 2;
}

.bb-slide-bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    transform: scale(1.07);
    transition: transform 7s ease;
}

.bb-slide.active .bb-slide-bg {
    transform: scale(1);
}

.bb-slide-one .bb-slide-bg {
    background-image:
        url('assets/video/1.avif');
}

.bb-slide-two .bb-slide-bg {
    background-image:
        url('assets/video/video1.gif');
}

.bb-slide-three .bb-slide-bg {
    background-image:
        url('assets/video/4.jpg');
}

.bb-slide-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        90deg,
        rgba(20,29,17,.82) 0%,
        rgba(20,29,17,.55) 48%,
        rgba(20,29,17,.10) 100%
    );
}

.bb-hero-inner {
    height: 100%;
    display: flex;
    align-items: center;
    position: relative;
    z-index: 3;
}

.bb-hero-content {
    max-width: 650px;
    color: white;
    padding: 30px 0 60px;
    opacity: 0;
    transform: translateY(25px);
    transition: .9s ease .2s;
}

.bb-slide.active .bb-hero-content {
    opacity: 1;
    transform: translateY(0);
}

.bb-hero-content .bb-kicker {
    color: #ded5ad;
    margin-bottom: 24px;
}

.bb-hero-content h1 {
    font-size: clamp(65px, 8vw, 110px);
    line-height: .87;
    color: white;
    letter-spacing: -2px;
    margin: 0 0 28px;
}

.bb-hero-content h1 em {
    color: #d5dfbd;
}

.bb-hero-content p {
    max-width: 480px;
    color: rgba(255,255,255,.85);
    font-size: 15px;
    font-weight: 300;
    line-height: 1.9;
    margin-bottom: 32px;
}

.bb-hero-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 13px;
}

.bb-slider-arrow {
    position: absolute;
    z-index: 5;
    top: 50%;
    transform: translateY(-50%);
    width: 43px;
    height: 43px;
    border-radius: 50%;
    border: 1px solid rgba(255,255,255,.6);
    background: rgba(255,255,255,.08);
    color: white;
    font-size: 27px;
    cursor: pointer;
    transition: .3s ease;
}

.bb-slider-arrow:hover {
    background: white;
    color: var(--dark);
}

.bb-slider-prev {
    left: 25px;
}

.bb-slider-next {
    right: 25px;
}

.bb-slider-dots {
    position: absolute;
    z-index: 5;
    bottom: 35px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 9px;
}

.bb-slider-dots button {
    border: 0;
    padding: 0;
    width: 8px;
    height: 8px;
    border-radius: 20px;
    background: rgba(255,255,255,.5);
    cursor: pointer;
    transition: .3s ease;
}

.bb-slider-dots button.active {
    width: 27px;
    background: white;
}

.bb-slide-count {
    position: absolute;
    right: 50px;
    bottom: 30px;
    z-index: 5;
    color: rgba(255,255,255,.8);
    font-size: 12px;
    letter-spacing: 2px;
}

/* =========================================
   INTRODUCTION
========================================= */

.bb-intro {
    padding: 115px 0;
    background: var(--cream);
}

.bb-intro-visual {
    position: relative;
    padding: 0 28px 28px 0;
}

.bb-intro-visual::before {
    content: "";
    position: absolute;
    width: 75%;
    height: 80%;
    bottom: 0;
    right: 0;
    background: #dfe5d4;
}

.bb-intro-visual img {
    width: 100%;
    height: 460px;
    object-fit: cover;
    position: relative;
    z-index: 1;
}

.bb-image-label {
    position: absolute;
    z-index: 2;
    right: 0;
    bottom: 48px;
    background: var(--green);
    color: white;
    padding: 17px 23px;
}

.bb-image-label small {
    display: block;
    font-size: 9px;
    letter-spacing: 2px;
}

.bb-image-label strong {
    display: block;
    font-family: 'Cormorant Garamond', serif;
    font-size: 25px;
    font-weight: 500;
}

.bb-intro-content {
    padding-left: 30px;
}

.bb-intro-content h2 {
    color: var(--dark);
    font-size: clamp(45px, 5vw, 66px);
    line-height: .98;
    margin: 20px 0;
}

.bb-intro-content h2 em {
    color: var(--green);
}

.bb-divider {
    width: 45px;
    height: 2px;
    background: var(--gold);
    margin: 25px 0;
}

.bb-intro-content p {
    color: var(--muted);
    font-size: 14px;
    line-height: 2;
    margin-bottom: 16px;
}

.bb-text-link {
    display: inline-flex;
    align-items: center;
    gap: 15px;
    color: var(--green);
    font-size: 10px;
    letter-spacing: 1.5px;
    font-weight: 700;
    margin-top: 15px;
    border-bottom: 1px solid #aab493;
    padding-bottom: 9px;
}

.bb-text-link span {
    font-size: 19px;
    transition: .3s ease;
}

.bb-text-link:hover span {
    transform: translateX(5px);
}

/* =========================================
   CATEGORY
========================================= */

.bb-categories {
    padding: 0 0 100px;
    background: var(--cream);
}

.bb-category-card {
    min-height: 340px;
    position: relative;
    display: flex;
    align-items: center;
    overflow: hidden;
    color: white !important;
}

.bb-category-bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    transition: transform .8s ease;
}

.bb-tea-category .bb-category-bg {
    background-image:
        url('assets/video/1.avif');
}

.bb-pickle-category .bb-category-bg {
    background-image:
        url('assets/video/5.jpg');
}

.bb-category-card::after {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg,rgba(24,34,18,.82),rgba(24,34,18,.12));
}

.bb-category-card:hover .bb-category-bg {
    transform: scale(1.07);
}

.bb-category-content {
    position: relative;
    z-index: 2;
    padding: 40px;
}

.bb-category-content small {
    color: #e1d8b7;
    letter-spacing: 2px;
    font-size: 9px;
}

.bb-category-content h3 {
    color: white;
    font-size: 49px;
    margin: 14px 0 5px;
}

.bb-category-content p {
    color: rgba(255,255,255,.85);
    font-size: 13px;
}

.bb-category-content strong {
    display: inline-block;
    margin-top: 19px;
    font-size: 10px;
    letter-spacing: 1.5px;
}

.bb-category-content strong span {
    font-size: 18px;
    margin-left: 9px;
}

/* =========================================
   PRODUCTS
========================================= */

.bb-products {
    background: white;
    padding: 105px 0;
}

.bb-products .bb-section-heading {
    margin-bottom: 48px;
}

.bb-home .product-card {
    height: 100%;
    border: 0 !important;
    border-radius: 0 !important;
    background: white;
    box-shadow: none !important;
    overflow: hidden;
    transition: transform .35s ease;
}

.bb-home .product-card:hover {
    transform: translateY(-6px);
}

.bb-home .product-card .product-img {
    height: 285px;
    overflow: hidden;
    background: #e9ecdf;
}

.bb-home .product-card .product-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .6s ease;
}

.bb-home .product-card:hover .product-img img {
    transform: scale(1.06);
}

.bb-home .product-card .card-body {
    padding: 18px 0;
}

.bb-home .product-card h6 {
    color: var(--dark) !important;
    font-family: 'Cormorant Garamond', serif;
    font-size: 23px;
    font-weight: 600;
}

.bb-home .product-card .btn {
    border-radius: 0;
    background: var(--green);
    border-color: var(--green);
    color: white;
    font-size: 10px;
    letter-spacing: 1px;
    padding: 10px 13px;
}

.bb-home .product-card .btn:hover {
    background: var(--dark);
    border-color: var(--dark);
}

.bb-empty {
    background: var(--cream);
    padding: 65px 20px;
    text-align: center;
}

.bb-empty h3 {
    font-size: 35px;
    color: var(--dark);
    margin: 15px 0;
}

.bb-empty p {
    color: var(--muted);
}

.bb-view-all {
    margin-top: 48px;
    text-align: center;
}

/* =========================================
   PROMOTIONAL BANNER
========================================= */

.bb-promo {
    min-height: 530px;
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
    background: var(--dark);
}

.bb-promo-bg {
    position: absolute;
    inset: 0;
    background:
        linear-gradient(90deg,rgba(28,40,23,.9),rgba(28,40,23,.3)),
        url('assets/video/1.avif')
        center/cover;
    transition: transform 8s ease;
}

.bb-promo:hover .bb-promo-bg {
    transform: scale(1.04);
}

.bb-promo-content {
    max-width: 600px;
    position: relative;
    z-index: 2;
    padding: 90px 0;
}

.bb-promo-content .bb-kicker {
    color: #ded5ad;
}

.bb-promo-content h2 {
    font-size: clamp(48px, 6vw, 75px);
    color: white;
    line-height: .98;
    margin: 22px 0;
}

.bb-promo-content h2 em {
    color: #d5dfbd;
}

.bb-promo-content p {
    color: rgba(255,255,255,.85);
    font-size: 14px;
    line-height: 1.9;
    max-width: 470px;
    margin-bottom: 30px;
}

/* =========================================
   STORY CARDS
========================================= */

.bb-story {
    background: var(--cream);
    padding: 110px 0;
}

.bb-story-card {
    background: white;
    height: 100%;
    overflow: hidden;
}

.bb-story-image {
    height: 320px;
    background-size: cover;
    background-position: center;
    transition: transform .7s ease;
}

.bb-story-card:hover .bb-story-image {
    transform: scale(1.04);
}

.bb-story-tea {
    background-image:
        url('assets/video/1.avif');
}

.bb-story-pickle {
    background-image:
        url('assets/video/2.jpeg');
}

.bb-story-card {
    display: flex;
    flex-direction: column;
}

.bb-story-card .bb-story-image {
    flex-shrink: 0;
}

.bb-story-body {
    padding: 30px;
}

.bb-story-body small {
    color: var(--green);
    font-size: 9px;
    letter-spacing: 2px;
    font-weight: 700;
}

.bb-story-body h3 {
    color: var(--dark);
    font-size: 34px;
    margin: 12px 0;
}

.bb-story-body p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
}

.bb-story-body a {
    display: inline-block;
    color: var(--green);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.4px;
    margin-top: 10px;
}

/* =========================================
   SELLER CTA
========================================= */

.bb-seller {
    padding: 100px 0;
    background: #e8ecdf;
}

.bb-seller-content {
    max-width: 760px;
    margin: auto;
}

.bb-seller-content h2 {
    color: var(--dark);
    font-size: clamp(48px, 6vw, 72px);
    line-height: .98;
    margin: 20px 0;
}

.bb-seller-content h2 em {
    color: var(--green);
}

.bb-seller-content p {
    max-width: 600px;
    margin: 0 auto 30px;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.9;
}

/* =========================================
   ANIMATION
========================================= */

.bb-reveal {
    opacity: 0;
    transform: translateY(30px);
    transition: opacity .8s ease, transform .8s ease;
}

.bb-reveal.bb-visible {
    opacity: 1;
    transform: translateY(0);
}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width: 991px) {
    .bb-hero {
        height: 650px;
        min-height: 600px;
    }

    .bb-intro-content {
        padding-left: 0;
    }

    .bb-intro-visual img {
        height: 390px;
    }
}

@media(max-width: 767px) {
    .bb-hero {
        height: 690px;
        min-height: 580px;
        max-height: 760px;
    }

    .bb-slide-overlay {
        background: linear-gradient(
            90deg,
            rgba(20,29,17,.82),
            rgba(20,29,17,.42)
        );
    }

    .bb-hero-content {
        max-width: 88%;
    }

    .bb-hero-content h1 {
        font-size: clamp(55px, 12vw, 78px);
    }

    .bb-hero-content p {
        font-size: 13px;
    }

    .bb-slider-prev {
        left: 10px;
    }

    .bb-slider-next {
        right: 10px;
    }

    .bb-slide-count {
        right: 15px;
        bottom: 29px;
    }

    .bb-intro {
        padding: 70px 0;
    }

    .bb-intro-visual img {
        height: 320px;
    }

    .bb-intro-content {
        padding-top: 15px;
    }

    .bb-intro-content h2 {
        font-size: 48px;
    }

    .bb-categories {
        padding-bottom: 70px;
    }

    .bb-category-card {
        min-height: 270px;
    }

    .bb-category-content {
        padding: 27px;
    }

    .bb-category-content h3 {
        font-size: 39px;
    }

    .bb-products,
    .bb-story {
        padding: 75px 0;
    }

    .bb-section-heading {
        margin-bottom: 35px;
    }

    .bb-section-heading h2 {
        font-size: 43px;
    }

    .bb-home .product-card .product-img {
        height: 190px;
    }

    .bb-promo {
        min-height: 460px;
    }

    .bb-promo-content {
        padding: 70px 12px;
    }

    .bb-story-image {
        height: 250px;
    }

    .bb-seller {
        padding: 75px 0;
    }
}

@media(max-width: 420px) {
    .bb-hero-content h1 {
        font-size: 54px;
    }

    .bb-button {
        padding: 13px 15px;
        gap: 12px;
        font-size: 9px;
    }

    .bb-category-content h3 {
        font-size: 34px;
    }
}

@media(prefers-reduced-motion: reduce) {
    .bb-home *,
    .bb-home *::before,
    .bb-home *::after {
        animation: none !important;
        transition-duration: .01ms !important;
    }

    .bb-home .bb-reveal {
        opacity: 1;
        transform: none;
    }
}

/* =========================================
   CONTACT & LOCATION
========================================= */
.bb-contact {
    padding: 110px 0;
    background: #fff;
}
.bb-contact .bb-section-heading { margin-bottom: 48px; }
.bb-contact-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #f6f5ef;
    box-shadow: 0 18px 55px rgba(48,60,41,.08);
}
.bb-contact-map-wrap { min-height: 590px; position: relative; background: #e5e9dc; }
#bbContactMap { width: 100%; height: 100%; min-height: 590px; z-index: 1; }
.bb-contact-map-label {
    position: absolute; z-index: 500; left: 24px; bottom: 24px;
    max-width: calc(100% - 48px); padding: 16px 20px;
    color: #fff; background: rgba(48,60,41,.94);
    box-shadow: 0 8px 25px rgba(0,0,0,.15);
}
.bb-contact-map-label strong { display:block; font-family:'Cormorant Garamond',serif; font-size:24px; font-weight:500; }
.bb-contact-map-label span { display:block; font-size:12px; color:rgba(255,255,255,.8); }
.bb-contact-form-wrap { padding: 55px 48px; }
.bb-contact-form-wrap h3 { color:var(--dark); font-family:'Cormorant Garamond',serif; font-size:43px; line-height:1; margin:12px 0 14px; }
.bb-contact-form-wrap > p { color:var(--muted); font-size:13px; line-height:1.8; margin-bottom:28px; }
.bb-contact-info { display:grid; gap:12px; margin-bottom:28px; }
.bb-contact-info a, .bb-contact-info div { color:var(--text); font-size:13px; display:flex; align-items:center; gap:12px; }
.bb-contact-info span { color:var(--green); font-size:17px; width:22px; text-align:center; }
.bb-contact-form .form-control {
    min-height:49px; border:1px solid #dfe2d6; border-radius:0;
    background:#fff; color:var(--text); font-family:'Jost',sans-serif;
    font-size:13px; box-shadow:none; padding:12px 14px;
}
.bb-contact-form textarea.form-control { min-height:125px; resize:vertical; }
.bb-contact-form .form-control:focus { border-color:var(--green); box-shadow:0 0 0 3px rgba(110,130,77,.10); }
.bb-contact-form .bb-button { cursor:pointer; }
.bb-contact-honeypot { position:absolute!important; left:-9999px!important; width:1px!important; height:1px!important; overflow:hidden!important; }
.bb-contact-alert { padding:13px 16px; margin-bottom:20px; font-size:13px; border:1px solid transparent; }
.bb-contact-alert.success { color:#315b35; background:#e9f3e7; border-color:#cfe2ca; }
.bb-contact-alert.danger { color:#842029; background:#f8d7da; border-color:#f1aeb5; }
.bb-contact-note { margin-top:18px; color:var(--muted); font-size:11px; line-height:1.7; }
@media(max-width:991px) {
    .bb-contact { padding:80px 0; }
    .bb-contact-layout { grid-template-columns:1fr; }
    .bb-contact-map-wrap, #bbContactMap { min-height:380px; }
}
@media(max-width:575px) {
    .bb-contact-form-wrap { padding:38px 24px; }
    .bb-contact-form-wrap h3 { font-size:37px; }
    .bb-contact-map-wrap, #bbContactMap { min-height:320px; }
    .bb-contact-map-label { left:14px; bottom:14px; max-width:calc(100% - 28px); }
}

</style>


<div class="bb-home">

    <!-- =====================================
         HERO SLIDER
    ====================================== -->

    <section class="bb-hero" id="bbHero">

        <article class="bb-slide bb-slide-one active">
            <div class="bb-slide-bg"></div>
            <div class="bb-slide-overlay"></div>

            <div class="container bb-hero-inner">
                <div class="bb-hero-content">
                    <span class="bb-kicker">THE TASTE OF ASSAM</span>

                    <h1>
                        A healthy<br>
                        <em>new world.</em>
                    </h1>

                    <p>
                        Discover the rich aroma of Assam tea and the
                        authentic flavours of traditional pickles.
                        A little taste of home, delivered to your door.
                    </p>

                    <div class="bb-hero-buttons">
                        <a href="<?= url('shop.php') ?>" class="bb-button">
                            DISCOVER OUR SHOP <span>→</span>
                        </a>

                        <a href="<?= url('register.php?role=seller') ?>"
                           class="bb-button bb-button-outline">
                            BECOME A SELLER
                        </a>
                    </div>
                </div>
            </div>
        </article>


        <article class="bb-slide bb-slide-two">
            <div class="bb-slide-bg"></div>
            <div class="bb-slide-overlay"></div>

            <div class="container bb-hero-inner">
                <div class="bb-hero-content">
                    <span class="bb-kicker">A MOMENT OF TRANQUILLITY</span>

                    <h1>
                        Experience<br>
                        <em>tea zen.</em>
                    </h1>

                    <p>
                        Slow down and enjoy the unmistakable character
                        of carefully selected Assam tea.
                    </p>

                    <div class="bb-hero-buttons">
                        <a href="<?= url('shop.php?category=tea') ?>"
                           class="bb-button">
                            EXPLORE ASSAM TEA <span>→</span>
                        </a>
                    </div>
                </div>
            </div>
        </article>


        <article class="bb-slide bb-slide-three">
            <div class="bb-slide-bg"></div>
            <div class="bb-slide-overlay"></div>

            <div class="container bb-hero-inner">
                <div class="bb-hero-content">
                    <span class="bb-kicker">TRADITION IN EVERY BITE</span>

                    <h1>
                        Happiness<br>
                        <em>in a jar.</em>
                    </h1>

                    <p>
                        Bring home the bold, tangy and spicy flavours
                        of lovingly prepared artisan pickles.
                    </p>

                    <div class="bb-hero-buttons">
                        <a href="<?= url('shop.php?category=pickle') ?>"
                           class="bb-button">
                            EXPLORE PICKLES <span>→</span>
                        </a>
                    </div>
                </div>
            </div>
        </article>


        <button type="button" class="bb-slider-arrow bb-slider-prev"
                id="bbPrev" aria-label="Previous slide">‹</button>

        <button type="button" class="bb-slider-arrow bb-slider-next"
                id="bbNext" aria-label="Next slide">›</button>

        <div class="bb-slider-dots" id="bbDots">
            <button type="button" class="active" aria-label="Slide 1"></button>
            <button type="button" aria-label="Slide 2"></button>
            <button type="button" aria-label="Slide 3"></button>
        </div>

        <div class="bb-slide-count">
            <span id="bbCurrent">01</span> / 03
        </div>

    </section>


    <!-- =====================================
         BRAND INTRODUCTION
    ====================================== -->

    <section class="bb-intro">
        <div class="container">
            <div class="row align-items-center g-5">

                <div class="col-lg-6 bb-reveal">
                    <div class="bb-intro-visual">
                        <img
                            src="https://images.unsplash.com/photo-1544787219-7f47ccb76574?auto=format&fit=crop&w=1100&q=85"
                            alt="Freshly prepared tea"
                            loading="lazy"
                        >

                        <div class="bb-image-label">
                            <small>Assam flavours</small>
                            <strong>Made with care.</strong>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 bb-reveal">
                    <div class="bb-intro-content">

                        <span class="bb-kicker">A LITTLE ABOUT US</span>

                        <h2>
                            Homemade.<br>
                            <em>Heartfelt. Authentic.</em>
                        </h2>

                        <div class="bb-divider"></div>

                        <p>
                            Assam is known for its beautiful tea gardens,
                            rich culinary heritage and unforgettable flavours.
                            Assam flavours brings these traditions closer to you.
                        </p>

                        <p>
                            Discover tea and artisan pickles from independent
                            sellers who take pride in what they make.
                            Every product has a story, and every flavour
                            brings warmth to your table.
                        </p>

                        <a href="<?= url('shop.php') ?>" class="bb-text-link">
                            EXPLORE OUR COLLECTION <span>→</span>
                        </a>

                    </div>
                </div>

            </div>
        </div>
    </section>


    <!-- =====================================
         CATEGORY SHOWCASE
    ====================================== -->

    <section class="bb-categories">
        <div class="container">
            <div class="row g-4">

                <div class="col-md-6 bb-reveal">
                    <a href="<?= url('shop.php?category=tea') ?>"
                       class="bb-category-card bb-tea-category">

                        <div class="bb-category-bg"></div>

                        <div class="bb-category-content">
                            <small>01 / OUR COLLECTION</small>
                            <h3>Assam Tea</h3>
                            <p>Discover the art of a perfect cup.</p>
                            <strong>SHOP TEA <span>→</span></strong>
                        </div>

                    </a>
                </div>

                <div class="col-md-6 bb-reveal">
                    <a href="<?= url('shop.php?category=pickle') ?>"
                       class="bb-category-card bb-pickle-category">

                        <div class="bb-category-bg"></div>

                        <div class="bb-category-content">
                            <small>02 / OUR COLLECTION</small>
                            <h3>Artisan Pickles</h3>
                            <p>Tradition, preserved in every jar.</p>
                            <strong>SHOP PICKLES <span>→</span></strong>
                        </div>

                    </a>
                </div>

            </div>
        </div>
    </section>


    <!-- =====================================
         RECENT PRODUCTS
    ====================================== -->

    <section class="bb-products">
        <div class="container">

            <div class="bb-section-heading bb-reveal">
                <span class="bb-kicker">A CAREFULLY CURATED COLLECTION</span>

                <h2>
                    Online <em>Tea & Pickle Shop</em>
                </h2>

                <p>
                    Discover something special from our independent sellers.
                </p>
            </div>

            <div class="row g-4">

                <?php if (empty($products)): ?>

                    <div class="col-12">
                        <div class="bb-empty">
                            <h3>Our collection is growing.</h3>

                            <p>
                                Wonderful products from our sellers
                                will appear here soon.
                            </p>

                            <a href="<?= url('register.php?role=seller') ?>"
                               class="bb-button">
                                BECOME A SELLER <span>→</span>
                            </a>
                        </div>
                    </div>

                <?php else: ?>

                    <?php foreach ($products as $p): ?>
                        <div class="col-6 col-lg-3 bb-reveal">
                            <?php include __DIR__ . '/includes/product_card.php'; ?>
                        </div>
                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <div class="bb-view-all">
                <a href="<?= url('shop.php') ?>" class="bb-button">
                    VIEW ALL PRODUCTS <span>→</span>
                </a>
            </div>

        </div>
    </section>


    <!-- =====================================
         PROMOTIONAL BANNER
    ====================================== -->

    <section class="bb-promo">
        <div class="bb-promo-bg"></div>

        <div class="container position-relative">
            <div class="bb-promo-content bb-reveal">

                <span class="bb-kicker">A LITTLE SOMETHING SPECIAL</span>

                <h2>
                    Make every moment<br>
                    <em>taste better.</em>
                </h2>

                <p>
                    From your morning cup of tea to your favourite
                    homemade meal, bring authentic Assam flavours
                    into your everyday moments.
                </p>

                <a href="<?= url('shop.php') ?>"
                   class="bb-button"
                   style="background:#fff;color:#303c29!important;border-color:#fff;">
                    SHOP THE COLLECTION <span>→</span>
                </a>

            </div>
        </div>
    </section>


    <!-- =====================================
         BRAND STORIES
    ====================================== -->

    <section class="bb-story">
        <div class="container">

            <div class="bb-section-heading bb-reveal">
                <span class="bb-kicker">ROOTED IN ASSAM</span>

                <h2>
                    Nature's goodness,<br>
                    <em>our tradition.</em>
                </h2>

                <p>
                    From the tea gardens to the family kitchen,
                    celebrate the flavours that make Assam special.
                </p>
            </div>

            <div class="row g-4">

                <div class="col-md-6 bb-reveal">
                    <article class="bb-story-card">
                        <div class="bb-story-image bb-story-tea"></div>

                        <div class="bb-story-body">
                            <small>THE ART OF TEA</small>

                            <h3>A cup full of character.</h3>

                            <p>
                                Discover the rich aroma and distinctive
                                character of Assam tea.
                            </p>

                            <a href="<?= url('shop.php?category=tea') ?>">
                                EXPLORE TEA →
                            </a>
                        </div>
                    </article>
                </div>

                <div class="col-md-6 bb-reveal">
                    <article class="bb-story-card">
                        <div class="bb-story-image bb-story-pickle"></div>

                        <div class="bb-story-body">
                            <small>THE JOY OF HOMEMADE</small>

                            <h3>Flavours worth sharing.</h3>

                            <p>
                                Celebrate the bold and memorable taste
                                of traditional-style pickles.
                            </p>

                            <a href="<?= url('shop.php?category=pickle') ?>">
                                EXPLORE PICKLES →
                            </a>
                        </div>
                    </article>
                </div>

            </div>
        </div>
    </section>


    <!-- =====================================
         CONTACT & VISIT US
    ====================================== -->
    <section class="bb-contact" id="contact">
        <div class="container">
            <div class="bb-section-heading bb-reveal">
                <span class="bb-kicker">WE WOULD LOVE TO HEAR FROM YOU</span>
                <h2>Let's start a <em>conversation.</em></h2>
                <p>Questions about our Assam tea, artisan pickles or becoming a seller? Send us a message or find us in Guwahati.</p>
            </div>

            <div class="bb-contact-layout bb-reveal">
                <div class="bb-contact-map-wrap">
                    <div id="bbContactMap" role="application" aria-label="Map showing Gandhi Basti, Guwahati, Assam"></div>
                    <div class="bb-contact-map-label">
                        <strong>Gandhi Basti</strong>
                        <span>Guwahati, Assam, India</span>
                    </div>
                </div>

                <div class="bb-contact-form-wrap">
                    <span class="bb-kicker">GET IN TOUCH</span>
                    <h3>Send us a message.</h3>
                    <p>Fill in the form below and our team will get back to you.</p>

                    <div class="bb-contact-info">
                        <a href="mailto:arshad@gmail.com"><span>✉</span> arshad@gmail.com</a>
                        <a href="tel:+919876543210"><span>☎</span> +91 98765 43210</a>
                        <div><span>⌖</span> Gandhi Basti, Guwahati, Assam, India</div>
                    </div>

                    <?php if (!empty($contactStatus)): ?>
                        <div class="bb-contact-alert <?= e($contactStatusType) ?>" role="status">
                            <?= e($contactStatus) ?>
                        </div>
                    <?php endif; ?>

                    <form class="bb-contact-form" method="post" action="<?= e(url('index.php')) ?>#contact">
                        <input type="hidden" name="bb_contact_form" value="1">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <div class="bb-contact-honeypot" aria-hidden="true">
                            <label for="bbWebsite">Leave this field empty</label>
                            <input type="text" name="website" id="bbWebsite" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <input class="form-control" type="text" name="contact_name" placeholder="Your name *" maxlength="100" autocomplete="name" required>
                            </div>
                            <div class="col-md-6">
                                <input class="form-control" type="email" name="contact_email" placeholder="Email address *" maxlength="190" autocomplete="email" required>
                            </div>
                            <div class="col-12">
                                <input class="form-control" type="tel" name="contact_phone" placeholder="Phone number" maxlength="30" autocomplete="tel">
                            </div>
                            <div class="col-12">
                                <input class="form-control" type="text" name="contact_subject" placeholder="Subject" maxlength="150">
                            </div>
                            <div class="col-12">
                                <textarea class="form-control" name="contact_message" placeholder="Your message *" maxlength="5000" required></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="bb-button">SEND MESSAGE <span>→</span></button>
                            </div>
                        </div>
                    </form>
                    <div class="bb-contact-note">Your details will only be used to respond to your enquiry.</div>
                </div>
            </div>
        </div>
    </section>



</div>


<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    /* =====================================
       HERO SLIDER
    ====================================== */

    const slides = document.querySelectorAll('.bb-slide');
    const dots = document.querySelectorAll('#bbDots button');
    const prev = document.getElementById('bbPrev');
    const next = document.getElementById('bbNext');
    const currentLabel = document.getElementById('bbCurrent');

    let currentSlide = 0;
    let sliderInterval = null;

    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    function showSlide(index) {

        if (!slides.length) return;

        currentSlide = (index + slides.length) % slides.length;

        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === currentSlide);
        });

        dots.forEach((dot, i) => {
            dot.classList.toggle('active', i === currentSlide);
        });

        if (currentLabel) {
            currentLabel.textContent =
                String(currentSlide + 1).padStart(2, '0');
        }
    }

    function startSlider() {

        clearInterval(sliderInterval);

        if (reducedMotion || slides.length < 2) return;

        sliderInterval = setInterval(function () {
            showSlide(currentSlide + 1);
        }, 6000);
    }

    next?.addEventListener('click', function () {
        showSlide(currentSlide + 1);
        startSlider();
    });

    prev?.addEventListener('click', function () {
        showSlide(currentSlide - 1);
        startSlider();
    });

    dots.forEach(function (dot, index) {
        dot.addEventListener('click', function () {
            showSlide(index);
            startSlider();
        });
    });

    startSlider();


    /* =====================================
       PAUSE SLIDER WHEN TAB IS HIDDEN
    ====================================== */

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            clearInterval(sliderInterval);
        } else {
            startSlider();
        }
    });


    /* =====================================
       SCROLL REVEAL
    ====================================== */

    const revealElements = document.querySelectorAll('.bb-reveal');

    if ('IntersectionObserver' in window && !reducedMotion) {

        const observer = new IntersectionObserver(function (entries, obs) {

            entries.forEach(function (entry) {

                if (entry.isIntersecting) {
                    entry.target.classList.add('bb-visible');
                    obs.unobserve(entry.target);
                }

            });

        }, {
            threshold: 0.12
        });

        revealElements.forEach(function (element) {
            observer.observe(element);
        });

    } else {

        revealElements.forEach(function (element) {
            element.classList.add('bb-visible');
        });

    }

});


    /* =====================================
       CONTACT MAP - OPENSTREETMAP / LEAFLET
    ====================================== */
    const contactMapElement = document.getElementById('bbContactMap');

    if (contactMapElement && window.L) {
        const contactMap = L.map('bbContactMap', {
            scrollWheelZoom: false
        }).setView([26.18155, 91.76194], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
        }).addTo(contactMap);

        const contactMarker = L.marker([26.18155, 91.76194]).addTo(contactMap);
        contactMarker.bindPopup('<strong>Brew &amp; Brine</strong><br>Gandhi Basti, Guwahati, Assam').openPopup();

        setTimeout(function () { contactMap.invalidateSize(); }, 250);
    }

</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
