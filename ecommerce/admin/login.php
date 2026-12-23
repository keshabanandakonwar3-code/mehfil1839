
<?php
require_once __DIR__.'/../includes/bootstrap.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    $s = $db->prepare("SELECT id,email,password FROM admins WHERE email=?");
    $s->bind_param('s', $email);
    $s->execute();

    $a = $s->get_result()->fetch_assoc();

    if ($a && password_verify($pass, $a['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $a['id'];
        redirect('admin/dashboard.php');
    }

    $error = 'Invalid admin credentials.';
}

$page_title = 'Admin Login';
include __DIR__.'/../includes/header.php';
?>

<style>
/* =====================================
   MARKETPLACE ADMIN LOGIN
===================================== */

.admin-login-page {
    min-height: 85vh;
    padding: 55px 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(circle at 10% 10%, #d8f5ec 0, transparent 35%),
        radial-gradient(circle at 90% 90%, #dcecff 0, transparent 35%),
        linear-gradient(135deg, #f5fbf9, #f3f6ff);
}

/* Decorative floating circles */

.admin-decoration {
    position: absolute;
    border-radius: 50%;
    filter: blur(1px);
    opacity: .55;
    animation: floatAdmin 8s ease-in-out infinite;
    pointer-events: none;
}

.admin-decoration.one {
    width: 220px;
    height: 220px;
    background: #9de4cf;
    top: 8%;
    left: 5%;
}

.admin-decoration.two {
    width: 280px;
    height: 280px;
    background: #b9d6ff;
    bottom: 5%;
    right: 5%;
    animation-delay: -3s;
}

.admin-decoration.three {
    width: 100px;
    height: 100px;
    background: #d3c5ff;
    bottom: 20%;
    left: 12%;
    animation-delay: -5s;
}

@keyframes floatAdmin {
    0%, 100% {
        transform: translateY(0) rotate(0deg);
    }

    50% {
        transform: translateY(-22px) rotate(8deg);
    }
}

/* Main Login Card */

.admin-login-card {
    width: 100%;
    max-width: 460px;
    position: relative;
    z-index: 2;
    background: rgba(255, 255, 255, .92);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, .8);
    border-radius: 28px;
    padding: 42px;
    box-shadow:
        0 25px 70px rgba(5, 63, 66, .12),
        0 5px 20px rgba(0, 0, 0, .03);
    animation: adminAppear .7s ease;
}

@keyframes adminAppear {
    from {
        opacity: 0;
        transform: translateY(25px) scale(.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Logo Icon */

.admin-logo {
    width: 76px;
    height: 76px;
    border-radius: 23px;
    background: linear-gradient(135deg, #006466, #053f42);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 31px;
    margin: 0 auto 24px;
    box-shadow: 0 12px 25px rgba(0, 100, 102, .25);
    transition: .4s ease;
}

.admin-logo:hover {
    transform: rotate(-8deg) scale(1.08);
}

/* Header */

.admin-heading {
    text-align: center;
    margin-bottom: 32px;
}

.admin-heading h2 {
    color: #123d3d;
    font-size: 29px;
    font-weight: 800;
    letter-spacing: -.8px;
    margin-bottom: 10px;
}

.admin-heading p {
    color: #7b898d;
    font-size: 14px;
    margin: 0;
}

.admin-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: #e7f7f1;
    color: #08765f;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    padding: 8px 13px;
    border-radius: 30px;
    margin-bottom: 17px;
}

/* Form */

.admin-form-group {
    margin-bottom: 22px;
}

.admin-form-group label {
    display: block;
    color: #244747;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 9px;
}

.admin-input-wrap {
    position: relative;
}

.admin-input-wrap i.input-icon {
    position: absolute;
    left: 17px;
    top: 50%;
    transform: translateY(-50%);
    color: #829b9a;
    font-size: 16px;
    transition: .3s;
}

.admin-input {
    width: 100%;
    height: 56px;
    border: 1.5px solid #e1eae8;
    border-radius: 14px;
    background: #f9fcfb;
    padding: 0 48px;
    color: #173d3d;
    font-size: 14px;
    outline: none;
    transition: .3s ease;
}

.admin-input::placeholder {
    color: #a6b3b2;
}

.admin-input:focus {
    border-color: #008577;
    background: white;
    box-shadow: 0 0 0 4px rgba(0, 133, 119, .09);
}

.admin-input-wrap:focus-within i.input-icon {
    color: #008577;
}

.password-toggle {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: none;
    color: #8a9d9c;
    cursor: pointer;
    padding: 5px;
}

.password-toggle:hover {
    color: #006466;
}

/* Login Button */

.admin-login-btn {
    width: 100%;
    height: 57px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg, #006466, #053f42);
    color: white;
    font-size: 15px;
    font-weight: 700;
    letter-spacing: .3px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    cursor: pointer;
    box-shadow: 0 10px 22px rgba(0, 100, 102, .20);
    transition: .3s ease;
}

.admin-login-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 30px rgba(0, 100, 102, .28);
    background: linear-gradient(135deg, #087c78, #064c4e);
}

.admin-login-btn:active {
    transform: scale(.98);
}

.admin-login-btn i {
    transition: transform .3s;
}

.admin-login-btn:hover i {
    transform: translateX(5px);
}

/* Error */

.admin-error {
    background: #fff0f0;
    border: 1px solid #ffd5d5;
    color: #bd3434;
    padding: 14px 16px;
    border-radius: 13px;
    font-size: 13px;
    margin-bottom: 23px;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: errorShake .35s ease;
}

@keyframes errorShake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-4px); }
    75% { transform: translateX(4px); }
}

/* Footer */

.admin-login-footer {
    margin-top: 28px;
    padding-top: 23px;
    border-top: 1px solid #edf2f0;
    text-align: center;
}

.admin-login-footer p {
    color: #829391;
    font-size: 12px;
    margin: 0;
    line-height: 1.8;
}

.admin-security {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    color: #16816d;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 12px;
}

/* Responsive */

@media (max-width: 576px) {
    .admin-login-page {
        padding: 35px 15px;
        min-height: 80vh;
    }

    .admin-login-card {
        padding: 30px 23px;
        border-radius: 23px;
    }

    .admin-heading h2 {
        font-size: 25px;
    }

    .admin-logo {
        width: 68px;
        height: 68px;
        border-radius: 20px;
    }

    .admin-decoration.one {
        width: 140px;
        height: 140px;
    }

    .admin-decoration.two {
        width: 170px;
        height: 170px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .admin-login-card,
    .admin-decoration {
        animation: none;
    }

    * {
        transition: none !important;
    }
}
</style>

<div class="admin-login-page">

    <div class="admin-decoration one"></div>
    <div class="admin-decoration two"></div>
    <div class="admin-decoration three"></div>

    <div class="admin-login-card">

        <div class="admin-logo">
            <i class="fas fa-shield-halved"></i>
        </div>

        <div class="admin-heading">


            <h2>Welcome Back</h2>

            <p>Sign in to manage your marketplace</p>

        </div>

        <?php if ($error): ?>
            <div class="admin-error" role="alert">
                <i class="fas fa-circle-exclamation"></i>
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="on">

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="admin-form-group">

                <label for="adminEmail">Email Address</label>

                <div class="admin-input-wrap">

                    <i class="fas fa-envelope input-icon"></i>

                    <input
                        class="admin-input"
                        id="adminEmail"
                        name="email"
                        type="email"
                        placeholder="Enter your admin email"
                        autocomplete="username"
                        required
                    >

                </div>

            </div>

            <div class="admin-form-group">

                <label for="adminPassword">Password</label>

                <div class="admin-input-wrap">

                    <i class="fas fa-key input-icon"></i>

                    <input
                        class="admin-input"
                        id="adminPassword"
                        name="password"
                        type="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        id="togglePassword"
                        aria-label="Show password"
                    >
                        <i class="fas fa-eye"></i>
                    </button>

                </div>

            </div>

            <button type="submit" class="admin-login-btn">

                <span>Sign In to Dashboard</span>

                <i class="fas fa-arrow-right"></i>

            </button>

        </form>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const password = document.getElementById('adminPassword');
    const toggle = document.getElementById('togglePassword');

    toggle.addEventListener('click', function () {

        const isPassword = password.type === 'password';

        password.type = isPassword ? 'text' : 'password';

        toggle.innerHTML = isPassword
            ? '<i class="fas fa-eye-slash"></i>'
            : '<i class="fas fa-eye"></i>';

        toggle.setAttribute(
            'aria-label',
            isPassword ? 'Hide password' : 'Show password'
        );

    });

});
</script>

<?php include __DIR__.'/../includes/footer.php'; ?>
