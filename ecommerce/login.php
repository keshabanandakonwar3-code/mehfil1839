
<?php
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    $s = $db->prepare("
        SELECT id, name, email, role, password
        FROM users
        WHERE email = ? AND status = 'active'
    ");

    $s->bind_param('s', $email);
    $s->execute();

    $u = $s->get_result()->fetch_assoc();

    if ($u && password_verify($pass, $u['password'])) {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'    => $u['id'],
            'name'  => $u['name'],
            'email' => $u['email'],
            'role'  => $u['role']
        ];

        redirect(
            $u['role'] === 'seller'
                ? 'seller/dashboard.php'
                : 'account.php'
        );
    }

    $error = 'Incorrect email or password.';
}

include __DIR__ . '/includes/header.php';
?>

<style>
/* =====================================
   ASSAM'S FLAVOURS LOGIN PAGE
===================================== */

.af-login {
    --af-green: #315b43;
    --af-dark: #203d2e;
    --af-muted: #77796f;
    --af-cream: #f7f7f0;

    background: var(--af-cream);
    padding: 75px 18px 90px;
    min-height: 75vh;
    position: relative;
    overflow: hidden;
}

.af-login::before,
.af-login::after {
    content: "";
    position: absolute;
    width: 330px;
    height: 330px;
    border-radius: 50%;
    background: rgba(114, 145, 99, .08);
    pointer-events: none;
}

.af-login::before {
    top: -150px;
    left: -120px;
}

.af-login::after {
    bottom: -180px;
    right: -120px;
}

.af-login-container {
    max-width: 1050px;
    margin: auto;
    position: relative;
    z-index: 1;
}

.af-login-card {
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 18px 55px rgba(40, 55, 40, .09);
    animation: afLoginAppear .7s ease both;
}

@keyframes afLoginAppear {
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

.af-login-visual {
    min-height: 560px;
    position: relative;
    display: flex;
    align-items: flex-end;
    padding: 55px 45px;
    color: #fff;
    background:
        linear-gradient(
            0deg,
            rgba(19, 42, 29, .88),
            rgba(19, 42, 29, .12)
        ),
        url('<?= e(url('assets/images/login-tea-garden.jpg')) ?>')
        center / cover no-repeat,
        #315b43;
}

.af-login-visual-content {
    position: relative;
    z-index: 1;
}

.af-login-visual .af-overline {
    color: #d9e6c9;
    font-size: 11px;
    letter-spacing: 3px;
    text-transform: uppercase;
    font-weight: 600;
    margin-bottom: 17px;
}

.af-login-visual h2 {
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: clamp(38px, 4vw, 53px);
    line-height: 1.08;
    font-weight: 600;
    margin-bottom: 18px;
}

.af-login-visual p {
    color: rgba(255,255,255,.85);
    font-size: 14px;
    line-height: 1.9;
    max-width: 350px;
    margin: 0;
}

/* RIGHT PANEL */

.af-login-form-panel {
    padding: 65px 55px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.af-login-form-panel .af-eyebrow {
    color: var(--af-green);
    text-transform: uppercase;
    letter-spacing: 3px;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 12px;
}

.af-login-form-panel h1 {
    font-family: 'Cormorant Garamond', Georgia, serif;
    color: var(--af-dark);
    font-size: 47px;
    font-weight: 600;
    line-height: 1.1;
    margin-bottom: 10px;
}

.af-login-subtitle {
    color: var(--af-muted);
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 32px;
}

.af-login-form .form-label {
    color: #354a3a;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: .5px;
    margin-bottom: 9px;
}

.af-login-form .form-control {
    min-height: 51px;
    border: 1px solid #e4e7df;
    border-radius: 3px;
    background: #fbfcf9;
    padding: 12px 15px;
    font-size: 14px;
    box-shadow: none;
    transition: .25s ease;
}

.af-login-form .form-control:focus {
    border-color: var(--af-green);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(49, 91, 67, .09);
}

.af-password-wrap {
    position: relative;
}

.af-password-wrap .form-control {
    padding-right: 48px;
}

.af-password-toggle {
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

.af-password-toggle:hover {
    color: var(--af-green);
}

.af-login-button {
    min-height: 52px;
    background: var(--af-green);
    color: #fff;
    border: 1px solid var(--af-green);
    border-radius: 3px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    transition: .3s ease;
}

.af-login-button:hover {
    background: var(--af-dark);
    border-color: var(--af-dark);
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(49, 91, 67, .18);
}

.af-login-register {
    margin-top: 27px;
    padding-top: 22px;
    border-top: 1px solid #edf0e9;
    color: var(--af-muted);
    text-align: center;
    font-size: 13px;
}

.af-login-register a {
    color: var(--af-green);
    font-weight: 700;
    text-decoration: none;
    margin-left: 4px;
}

.af-login-register a:hover {
    text-decoration: underline;
}

.af-login-security {
    margin-top: 24px;
    color: #92968c;
    font-size: 11px;
    text-align: center;
}

.af-login-security i {
    color: var(--af-green);
    margin-right: 5px;
}

/* RESPONSIVE */

@media (max-width: 767px) {
    .af-login {
        padding: 35px 14px 50px;
    }

    .af-login-card {
        grid-template-columns: 1fr;
    }

    .af-login-visual {
        min-height: 260px;
        padding: 32px 28px;
        background-position: center 55%;
    }

    .af-login-visual h2 {
        font-size: 37px;
    }

    .af-login-visual p {
        font-size: 13px;
    }

    .af-login-form-panel {
        padding: 42px 27px;
    }

    .af-login-form-panel h1 {
        font-size: 40px;
    }
}

@media (max-width: 380px) {
    .af-login-form-panel {
        padding: 35px 20px;
    }

    .af-login-visual {
        min-height: 230px;
    }
}
</style>

<section class="af-login">
    <div class="af-login-container">

        <div class="af-login-card">

            <!-- LEFT BRAND PANEL -->
            <div class="af-login-visual">
                    <h1>logo tu eyat ahibo</h1>
            </div>

            <!-- LOGIN FORM -->
            <div class="af-login-form-panel">

                <div class="af-eyebrow">
                    Welcome Back
                </div>

                <h1>Login</h1>

                <p class="af-login-subtitle">
                    Sign in to continue your journey through the
                    authentic flavours of Assam.
                </p>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-1 small mb-4">
                        <i class="fa-solid fa-circle-exclamation me-2"></i>
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="af-login-form">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= csrf_token() ?>"
                    >

                    <div class="mb-4">
                        <label class="form-label" for="loginEmail">
                            Email Address
                        </label>

                        <input
                            class="form-control"
                            type="email"
                            id="loginEmail"
                            name="email"
                            placeholder="Enter your email address"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="loginPassword">
                            Password
                        </label>

                        <div class="af-password-wrap">
                            <input
                                class="form-control"
                                type="password"
                                id="loginPassword"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="af-password-toggle"
                                id="toggleLoginPassword"
                                aria-label="Show password"
                                aria-pressed="false"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="btn af-login-button w-100"
                    >
                        Login to Your Account
                        <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>

                </form>

                <div class="af-login-register">
                    New to Assam's flavours?
                    <a href="<?= url('register.php') ?>">
                        Create an account
                    </a>
                </div>

                <div class="af-login-security">
                    <i class="fa-solid fa-lock"></i>
                    Your account is protected with secure login.
                </div>

            </div>

        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const password = document.getElementById('loginPassword');
    const toggle = document.getElementById('toggleLoginPassword');

    if (!password || !toggle) return;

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
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
