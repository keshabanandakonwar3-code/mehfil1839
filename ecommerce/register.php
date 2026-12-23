
<?php
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'Create Account';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name  = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $role  = ($_POST['role'] ?? 'customer') === 'seller'
        ? 'seller'
        : 'customer';
    $pass = $_POST['password'] ?? '';

    if (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($pass) < 8
    ) {
        $error = 'Enter your name, a valid email and a password of at least 8 characters.';
    } else {
        try {
            $hash = password_hash($pass, PASSWORD_DEFAULT);

            $s = $db->prepare("
                INSERT INTO users(name, email, phone, password, role)
                VALUES(?,?,?,?,?)
            ");

            $s->bind_param(
                'sssss',
                $name,
                $email,
                $phone,
                $hash,
                $role
            );

            $s->execute();

            $_SESSION['user'] = [
                'id'    => $db->insert_id,
                'name'  => $name,
                'email' => $email,
                'role'  => $role
            ];

            session_regenerate_id(true);

            flash('Welcome! Your account has been created.');

            redirect(
                $role === 'seller'
                    ? 'seller/dashboard.php'
                    : 'account.php'
            );

        } catch (mysqli_sql_exception $e) {
            $error = $e->getCode() === 1062
                ? 'This email address is already registered.'
                : 'Could not create account.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<style>
/* =========================================
   ASSAM'S FLAVOURS - REGISTER PAGE
========================================= */

.af-register {
    --af-green: #315b43;
    --af-dark: #203d2e;
    --af-muted: #77796f;
    --af-cream: #f7f7f0;

    background: var(--af-cream);
    padding: 65px 18px 85px;
    min-height: 75vh;
    position: relative;
    overflow: hidden;
}

.af-register::before,
.af-register::after {
    content: "";
    position: absolute;
    width: 340px;
    height: 340px;
    border-radius: 50%;
    background: rgba(114, 145, 99, .08);
    pointer-events: none;
}

.af-register::before {
    top: -160px;
    left: -130px;
}

.af-register::after {
    bottom: -190px;
    right: -130px;
}

.af-register-container {
    max-width: 1100px;
    margin: auto;
    position: relative;
    z-index: 1;
}

.af-register-card {
    display: grid;
    grid-template-columns: .95fr 1.05fr;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 18px 55px rgba(40, 55, 40, .09);
    animation: afRegisterAppear .7s ease both;
}

@keyframes afRegisterAppear {
    from {
        opacity: 0;
        transform: translateY(22px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* LEFT PANEL */

.af-register-visual {
    min-height: 650px;
    position: relative;
    display: flex;
    align-items: flex-end;
    padding: 55px 45px;
    color: #fff;

    background:
        linear-gradient(
            0deg,
            rgba(19, 42, 29, .92),
            rgba(19, 42, 29, .18)
        ),
        url('<?= e(url('assets/images/login-tea-garden.jpg')) ?>')
        center / cover no-repeat,
        #315b43;
}

.af-register-visual-content {
    position: relative;
    z-index: 1;
}

.af-register-overline {
    color: #d9e6c9;
    font-size: 11px;
    letter-spacing: 3px;
    text-transform: uppercase;
    font-weight: 600;
    margin-bottom: 16px;
}

.af-register-visual h2 {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: clamp(38px, 4vw, 53px);
    line-height: 1.08;
    font-weight: 600;
    margin-bottom: 18px;
    color: #fff;
}

.af-register-visual p {
    color: rgba(255,255,255,.85);
    font-size: 14px;
    line-height: 1.9;
    max-width: 350px;
    margin: 0;
}

/* ROTATING LOGO */

.af-register-logo-wrap {
    width: 145px;
    height: 145px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 25px;
    animation: afRegisterFloat 3.5s ease-in-out infinite;
}

.af-register-logo {
    width: 125px;
    height: 125px;
    object-fit: contain;
    position: relative;
    z-index: 2;
    display: block;
    filter: drop-shadow(0 8px 12px rgba(0,0,0,.2));
    animation: afRegisterRotate 12s linear infinite;
    transition: filter .3s ease;
}

.af-register-logo-wrap:hover .af-register-logo {
    animation-duration: 3s;
    filter: drop-shadow(0 10px 18px rgba(211,230,183,.45));
}

.af-register-logo-glow {
    position: absolute;
    width: 115px;
    height: 115px;
    border-radius: 50%;
    background: rgba(215,238,190,.15);
    filter: blur(22px);
    animation: afRegisterGlow 3s ease-in-out infinite alternate;
}

@keyframes afRegisterRotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

@keyframes afRegisterFloat {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-9px); }
}

@keyframes afRegisterGlow {
    from {
        opacity: .35;
        transform: scale(.85);
    }
    to {
        opacity: .9;
        transform: scale(1.15);
    }
}

/* RIGHT FORM PANEL */

.af-register-form-panel {
    padding: 55px 55px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.af-register-eyebrow {
    color: var(--af-green);
    text-transform: uppercase;
    letter-spacing: 3px;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 11px;
}

.af-register-form-panel h1 {
    font-family: 'Cormorant Garamond', Georgia, serif;
    color: var(--af-dark);
    font-size: 46px;
    font-weight: 600;
    line-height: 1.1;
    margin-bottom: 10px;
}

.af-register-subtitle {
    color: var(--af-muted);
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 27px;
}

/* FORM FIELDS */

.af-register-form .form-label {
    color: #354a3a;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: .5px;
    margin-bottom: 8px;
}

.af-register-form .form-control,
.af-register-form .form-select {
    min-height: 49px;
    border: 1px solid #e4e7df;
    border-radius: 3px;
    background-color: #fbfcf9;
    padding: 11px 14px;
    font-size: 13px;
    box-shadow: none;
    transition: .25s ease;
}

.af-register-form .form-control:focus,
.af-register-form .form-select:focus {
    border-color: var(--af-green);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(49,91,67,.09);
}

.af-register-form .form-select {
    cursor: pointer;
}

/* ROLE SELECT */

.af-role-note {
    background: #f3f6ef;
    border-left: 3px solid var(--af-green);
    padding: 11px 13px;
    color: #687466;
    font-size: 11px;
    line-height: 1.6;
    margin-top: 9px;
    border-radius: 2px;
}

/* PASSWORD */

.af-register-password-wrap {
    position: relative;
}

.af-register-password-wrap .form-control {
    padding-right: 48px;
}

.af-register-password-toggle {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    border: 0;
    background: transparent;
    color: #77796f;
    padding: 5px;
    cursor: pointer;
}

.af-register-password-toggle:hover {
    color: var(--af-green);
}

/* PASSWORD STRENGTH */

.af-password-strength {
    height: 4px;
    background: #e9ece5;
    border-radius: 10px;
    margin-top: 9px;
    overflow: hidden;
}

.af-password-strength-bar {
    width: 0;
    height: 100%;
    background: #b85c45;
    border-radius: 10px;
    transition: width .3s ease, background .3s ease;
}

.af-password-hint {
    font-size: 10px;
    color: #92968c;
    margin-top: 6px;
}

/* SUBMIT BUTTON */

.af-register-button {
    min-height: 52px;
    background: var(--af-green);
    color: #fff;
    border: 1px solid var(--af-green);
    border-radius: 3px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    transition: .3s ease;
}

.af-register-button:hover {
    background: var(--af-dark);
    border-color: var(--af-dark);
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(49,91,67,.18);
}

.af-register-login {
    margin-top: 23px;
    padding-top: 20px;
    border-top: 1px solid #edf0e9;
    color: var(--af-muted);
    text-align: center;
    font-size: 13px;
}

.af-register-login a {
    color: var(--af-green);
    font-weight: 700;
    text-decoration: none;
    margin-left: 4px;
}

.af-register-login a:hover {
    text-decoration: underline;
}

.af-register-security {
    margin-top: 18px;
    color: #92968c;
    font-size: 11px;
    text-align: center;
}

.af-register-security i {
    color: var(--af-green);
    margin-right: 5px;
}

/* RESPONSIVE */

@media (max-width: 767px) {
    .af-register {
        padding: 35px 14px 50px;
    }

    .af-register-card {
        grid-template-columns: 1fr;
    }

    .af-register-visual {
        min-height: 270px;
        padding: 30px 28px;
        background-position: center 55%;
    }

    .af-register-visual h2 {
        font-size: 37px;
    }

    .af-register-visual p {
        font-size: 13px;
    }

    .af-register-logo-wrap {
        width: 105px;
        height: 105px;
        margin-bottom: 17px;
    }

    .af-register-logo {
        width: 95px;
        height: 95px;
    }

    .af-register-logo-glow {
        width: 85px;
        height: 85px;
    }

    .af-register-form-panel {
        padding: 40px 27px;
    }

    .af-register-form-panel h1 {
        font-size: 40px;
    }
}

@media (max-width: 380px) {
    .af-register-form-panel {
        padding: 32px 20px;
    }

    .af-register-visual {
        min-height: 240px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .af-register-card,
    .af-register-logo-wrap,
    .af-register-logo,
    .af-register-logo-glow {
        animation: none !important;
    }

    .af-register-button,
    .af-register-form .form-control,
    .af-register-form .form-select {
        transition: none;
    }
}
</style>

<section class="af-register">
    <div class="af-register-container">

        <div class="af-register-card">

            <!-- LEFT BRAND PANEL -->
            <div class="af-register-visual">
                <h1>logo ahibo eyat</h1>
            </div>

            <!-- REGISTRATION FORM -->
            <div class="af-register-form-panel">

                <div class="af-register-eyebrow">
                    Join Our Marketplace
                </div>

                <h1>Create Account</h1>

                <p class="af-register-subtitle">
                    Create your account and become part of
                    Assam's flavours.
                </p>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-1 small mb-4">
                        <i class="fa-solid fa-circle-exclamation me-2"></i>
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="af-register-form">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= csrf_token() ?>"
                    >

                    <!-- ACCOUNT TYPE -->
                    <div class="mb-3">

                        <label class="form-label" for="registerRole">
                            I want to
                        </label>

                        <select
                            class="form-select"
                            name="role"
                            id="registerRole"
                        >
                            <option
                                value="customer"
                                <?= ($_POST['role'] ?? 'customer') === 'customer' ? 'selected' : '' ?>
                            >
                                Shop as a customer
                            </option>

                            <option
                                value="seller"
                                <?= (
                                    ($_POST['role'] ?? $_GET['role'] ?? '') === 'seller'
                                ) ? 'selected' : '' ?>
                            >
                                Sell products
                            </option>
                        </select>

                        <div class="af-role-note" id="afRoleNote">
                            <i class="fa-solid fa-basket-shopping me-1"></i>
                            Create a customer account to explore and purchase
                            authentic Assam products.
                        </div>

                    </div>

                    <!-- FULL NAME -->
                    <div class="mb-3">

                        <label class="form-label" for="registerName">
                            Full Name
                        </label>

                        <input
                            class="form-control"
                            type="text"
                            id="registerName"
                            name="name"
                            placeholder="Enter your full name"
                            value="<?= e($_POST['name'] ?? '') ?>"
                            autocomplete="name"
                            required
                        >

                    </div>

                    <!-- EMAIL -->
                    <div class="mb-3">

                        <label class="form-label" for="registerEmail">
                            Email Address
                        </label>

                        <input
                            class="form-control"
                            type="email"
                            id="registerEmail"
                            name="email"
                            placeholder="Enter your email address"
                            value="<?= e($_POST['email'] ?? '') ?>"
                            autocomplete="email"
                            required
                        >

                    </div>

                    <!-- PHONE -->
                    <div class="mb-3">

                        <label class="form-label" for="registerPhone">
                            Phone Number
                        </label>

                        <input
                            class="form-control"
                            type="tel"
                            id="registerPhone"
                            name="phone"
                            placeholder="Enter your phone number"
                            value="<?= e($_POST['phone'] ?? '') ?>"
                            autocomplete="tel"
                        >

                    </div>

                    <!-- PASSWORD -->
                    <div class="mb-4">

                        <label class="form-label" for="registerPassword">
                            Password
                        </label>

                        <div class="af-register-password-wrap">

                            <input
                                class="form-control"
                                type="password"
                                id="registerPassword"
                                name="password"
                                placeholder="Create a password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="af-register-password-toggle"
                                id="toggleRegisterPassword"
                                aria-label="Show password"
                                aria-pressed="false"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>

                        </div>

                        <div class="af-password-strength">
                            <div
                                class="af-password-strength-bar"
                                id="afPasswordStrengthBar"
                            ></div>
                        </div>

                        <div class="af-password-hint" id="afPasswordHint">
                            Use at least 8 characters.
                        </div>

                    </div>

                    <!-- SUBMIT -->
                    <button
                        type="submit"
                        class="btn af-register-button w-100"
                    >
                        Create My Account
                        <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>

                </form>

                <div class="af-register-login">
                    Already registered?
                    <a href="<?= url('login.php') ?>">
                        Login to your account
                    </a>
                </div>

                <div class="af-register-security">
                    <i class="fa-solid fa-shield-halved"></i>
                    Your information is handled securely.
                </div>

            </div>

        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // SHOW / HIDE PASSWORD
    const password = document.getElementById('registerPassword');
    const toggle = document.getElementById('toggleRegisterPassword');

    if (password && toggle) {
        toggle.addEventListener('click', function () {

            const isHidden = password.type === 'password';

            password.type = isHidden ? 'text' : 'password';

            toggle.innerHTML = isHidden
                ? '<i class="fa-regular fa-eye-slash"></i>'
                : '<i class="fa-regular fa-eye"></i>';

            toggle.setAttribute('aria-pressed', isHidden ? 'true' : 'false');

            toggle.setAttribute(
                'aria-label',
                isHidden ? 'Hide password' : 'Show password'
            );
        });
    }

    // PASSWORD STRENGTH INDICATOR
    const strengthBar = document.getElementById('afPasswordStrengthBar');
    const strengthHint = document.getElementById('afPasswordHint');

    if (password && strengthBar && strengthHint) {
        password.addEventListener('input', function () {

            const value = password.value;
            let score = 0;

            if (value.length >= 8) score++;
            if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
            if (/[0-9]/.test(value)) score++;
            if (/[^a-zA-Z0-9]/.test(value)) score++;

            const levels = [
                { width: '0%', color: '#e9ece5', text: 'Use at least 8 characters.' },
                { width: '25%', color: '#c65b48', text: 'Weak password.' },
                { width: '50%', color: '#d69b42', text: 'Fair password.' },
                { width: '75%', color: '#88a65d', text: 'Good password.' },
                { width: '100%', color: '#315b43', text: 'Strong password.' }
            ];

            const level = levels[score];

            strengthBar.style.width = level.width;
            strengthBar.style.background = level.color;
            strengthHint.textContent = level.text;
        });
    }

    // CUSTOMER / SELLER DESCRIPTION
    const roleSelect = document.getElementById('registerRole');
    const roleNote = document.getElementById('afRoleNote');

    function updateRoleNote() {
        if (!roleSelect || !roleNote) return;

        if (roleSelect.value === 'seller') {
            roleNote.innerHTML =
                '<i class="fa-solid fa-store me-1"></i> ' +
                'Create a seller account to list and sell your tea and pickle products.';
        } else {
            roleNote.innerHTML =
                '<i class="fa-solid fa-basket-shopping me-1"></i> ' +
                'Create a customer account to explore and purchase authentic Assam products.';
        }
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', updateRoleNote);
        updateRoleNote();
    }

});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
