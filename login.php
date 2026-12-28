
<?php
require 'includes/functions.php';

function safe_next($n) {
    return preg_match('/^(index|property|my_enquiries)\.php(\?id=\d+)?$/', (string)$n) ? $n : 'index.php';
}

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . $next);
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    if (($_SESSION['login_lock'] ?? 0) > time()) {

        $error = 'Too many failed attempts. Please wait a minute and try again.';

    } else {

        $email = trim($_POST['email'] ?? '');

        $st = $conn->prepare("SELECT user_id, full_name, password_hash FROM users WHERE email = ?");
        $st->bind_param("s", $email);
        $st->execute();

        $u = $st->get_result()->fetch_assoc();

        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $u['user_id'];
            $_SESSION['user_name'] = $u['full_name'];

            unset($_SESSION['login_fails'], $_SESSION['login_lock']);

            flash('Welcome back, ' . $u['full_name'] . '!');

            header('Location: ' . $next);
            exit;

        }

        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;

        if ($_SESSION['login_fails'] >= 5) {
            $_SESSION['login_lock'] = time() + 60;
            $_SESSION['login_fails'] = 0;
        }

        $error = 'Incorrect email or password.';
    }
}
?>

<style>

/* Main Login Layout */

.user-login-page {
    width: 100%;
    min-height: 75vh;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 50px 15px 60px;

    background: linear-gradient(
        135deg,
        #102a43,
        #1c4966,
        #287b91
    );

    box-sizing: border-box;
}

/* Login Wrapper */

.user-login-page .login-wrap {
    width: 100%;
    max-width: 440px;
    margin: 0 auto;
}

/* Login Card */

.user-login-page .panel {
    width: 100%;
    background: #fff;
    padding: 35px;
    border-radius: 16px;
    border: none;
    box-shadow: 0 12px 35px rgba(0,0,0,0.20);
    box-sizing: border-box;
}

/* Icon */

.user-login-icon {
    width: 70px;
    height: 70px;
    background: #e6f3f7;
    color: #167d9a;
    border-radius: 50%;

    display: flex;
    justify-content: center;
    align-items: center;

    font-size: 32px;
    margin: 0 auto 18px;
}

/* Heading */

.user-login-page h1 {
    color: #102a43;
    font-weight: 700;
    text-align: center;
}

.login-subtitle {
    text-align: center;
    color: #829ab1;
    margin-bottom: 25px;
}

/* Labels */

.user-login-page .form-label {
    font-weight: 600;
    color: #334e68;
}

/* Input Fields */

.user-login-page .form-control {
    width: 100%;
    padding: 13px;
    border: 1px solid #d9e2ec;
    border-radius: 9px;
    box-sizing: border-box;
}

.user-login-page .form-control:focus {
    border-color: #167d9a;
    box-shadow: 0 0 0 3px rgba(22,125,154,0.12);
}

/* Button */

.user-login-page .btn-main {
    background: #167d9a;
    color: white;
    border: none;
    padding: 13px;
    border-radius: 9px;
    font-size: 16px;
    font-weight: 600;
    transition: 0.3s;
}

.user-login-page .btn-main:hover {
    background: #102a43;
}

/* Register Link */

.register-link {
    text-align: center;
    margin-top: 22px;
    color: #718096;
}

.register-link a {
    color: #167d9a;
    font-weight: 700;
    text-decoration: none;
}

.register-link a:hover {
    color: #102a43;
    text-decoration: underline;
}

/* Security */

.login-security {
    text-align: center;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #edf2f7;
    color: #829ab1;
    font-size: 13px;
}

/* Mobile Responsive */

@media (max-width: 576px) {

    .user-login-page {
        padding: 30px 15px 45px;
    }

    .user-login-page .panel {
        padding: 25px 20px;
    }

}

</style>


<!-- User Login Page -->

<main class="user-login-page">

    <div class="login-wrap">

        <form method="POST" class="panel" autocomplete="off">

            <?= csrf_field() ?>

            <input
                type="hidden"
                name="next"
                value="<?= e($next) ?>"
            >

            <!-- User Icon -->

            <div class="user-login-icon">

                <i class="bi bi-person-circle"></i>

            </div>


            <!-- Heading -->

            <h1 class="h3 mb-2">
                Welcome Back!
            </h1>

            <p class="login-subtitle">
                Login to access your real estate account.
            </p>


            <!-- Error Message -->

            <?php if ($error): ?>

                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-circle me-2"></i>

                    <?= e($error) ?>

                </div>

            <?php endif; ?>


            <!-- Email -->

            <div class="mb-3">

                <label class="form-label" for="email">
                    Email Address
                </label>

                <input
                    id="email"
                    name="email"
                    type="email"
                    class="form-control"
                    placeholder="Enter your email"
                    value=""
                    autocomplete="off"
                    required
                >

            </div>


            <!-- Password -->

            <div class="mb-4">

                <label class="form-label" for="password">
                    Password
                </label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    class="form-control"
                    placeholder="Enter your password"
                    value=""
                    autocomplete="new-password"
                    required
                >

            </div>


            <!-- Login Button -->

            <button type="submit" class="btn btn-main w-100">

                <i class="bi bi-box-arrow-in-right me-2"></i>

                Login to Your Account

            </button>


            <!-- Register Link -->

            <div class="register-link">

                New here?

                <a href="register.php?next=<?= urlencode($next) ?>">
                    Create an Account
                </a>

            </div>


            <!-- Security -->

            <div class="login-security">

                <i class="bi bi-shield-check me-1"></i>

                Secure User Login

            </div>

        </form>

    </div>

</main>
