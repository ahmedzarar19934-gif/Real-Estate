```php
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

$err = [];
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    foreach ($old as $k => $_) {
        $old[$k] = trim($_POST[$k] ?? '');
    }

    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (strlen($old['full_name']) < 2 || strlen($old['full_name']) > 100)
        $err['full_name'] = 'Please enter your full name (2 to 100 characters).';

    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100)
        $err['email'] = 'Please enter a valid email address.';

    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $old['phone']))
        $err['phone'] = 'Phone may contain digits only.';

    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass))
        $err['password'] = 'Password must be at least 8 characters and contain a letter and a number.';

    if ($pass !== $pass2)
        $err['password2'] = 'Passwords do not match.';

    if (!$err) {

        $c = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $c->bind_param("s", $old['email']);
        $c->execute();

        if ($c->get_result()->fetch_assoc()) {
            $err['email'] = 'An account with this email already exists. Please log in.';
        }
    }

    if (!$err) {

        $hash = password_hash($pass, PASSWORD_DEFAULT);

        try {

            $ins = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash) VALUES (?,?,?,?)");

            $ins->bind_param("ssss", $old['full_name'], $old['email'], $old['phone'], $hash);

            $ins->execute();

            session_regenerate_id(true);

            $_SESSION['user_id'] = $conn->insert_id;
            $_SESSION['user_name'] = $old['full_name'];

            flash('Welcome, ' . $old['full_name'] . '! Your account has been created.');

            header('Location: ' . $next);
            exit;

        } catch (mysqli_sql_exception $ex) {

            $err['email'] = 'An account with this email already exists. Please log in.';
        }
    }
}

$base = '';
$area = 'public';
$title = 'Create Account';

include 'includes/header.php';

$cls = fn($k) => isset($err[$k]) ? 'is-invalid' : '';

?>

<style>

/* Registration Background */

.register-page {
    min-height: 90vh;

    display: flex;
    justify-content: center;
    align-items: center;

    padding: 40px 15px;

    background: linear-gradient(
        135deg,
        #102a43,
        #1c4966,
        #287b91
    );
}

/* Registration Container */

.register-wrap {
    width: 100%;
    max-width: 520px;
}

/* Registration Card */

.register-wrap .panel {

    background: #ffffff;

    padding: 35px;

    border-radius: 18px;

    box-shadow: 0 15px 45px rgba(0,0,0,0.25);

    border: none;

    transition: 0.3s ease;
}

.register-wrap .panel:hover {
    transform: translateY(-4px);
}

/* Register Icon */

.register-icon {

    width: 75px;
    height: 75px;

    background: #e6f3f7;

    color: #167d9a;

    border-radius: 50%;

    display: flex;
    justify-content: center;
    align-items: center;

    font-size: 32px;

    margin: 0 auto 15px;
}

/* Heading */

.register-wrap h1 {

    text-align: center;

    color: #102a43;

    font-weight: 700;
}

.register-subtitle {

    text-align: center;

    color: #829ab1;

    margin-bottom: 25px;
}

/* Form Labels */

.register-wrap .form-label {

    font-weight: 600;

    color: #334e68;
}

/* Inputs */

.register-wrap .form-control {

    padding: 12px;

    border-radius: 9px;

    border: 1px solid #d9e2ec;

    transition: 0.3s;
}

.register-wrap .form-control:focus {

    border-color: #167d9a;

    box-shadow: 0 0 0 3px rgba(22,125,154,0.12);
}

/* Register Button */

.register-wrap .btn-main {

    background: #167d9a;

    color: white;

    border: none;

    padding: 13px;

    border-radius: 9px;

    font-size: 16px;

    font-weight: 600;

    transition: 0.3s;
}

.register-wrap .btn-main:hover {

    background: #102a43;

    transform: translateY(-2px);

    box-shadow: 0 6px 15px rgba(16,42,67,0.2);
}

/* Login Link */

.register-login-link {

    text-align: center;

    margin-top: 22px;

    color: #718096;

    font-size: 14px;
}

.register-login-link a {

    color: #167d9a;

    font-weight: 700;

    text-decoration: none;
}

.register-login-link a:hover {

    color: #102a43;

    text-decoration: underline;
}

/* Password Strength */

.password-hint {

    font-size: 12px;

    color: #829ab1;

    margin-top: 6px;
}

/* Security Text */

.register-security {

    text-align: center;

    color: #829ab1;

    font-size: 13px;

    margin-top: 20px;
}

/* Mobile Responsive */

@media(max-width: 480px) {

    .register-wrap .panel {
        padding: 25px 20px;
    }

    .register-page {
        padding: 25px 10px;
    }

}

</style>


<main class="register-page">

<div class="register-wrap px-3">

<form method="POST" class="panel" id="regform" autocomplete="off">

    <?= csrf_field() ?>

    <input
        type="hidden"
        name="next"
        value="<?= e($next) ?>"
    >


    <!-- Register Icon -->

    <div class="register-icon">

        <i class="bi bi-person-plus-fill"></i>

    </div>


    <!-- Heading -->

    <h1 class="h3 mb-2">
        Create Your Account
    </h1>

    <p class="register-subtitle">
        Join us and explore your dream properties.
    </p>


    <!-- Full Name -->

    <div class="mb-3">

        <label class="form-label" for="full_name">
            Full Name
        </label>

        <input
            id="full_name"
            name="full_name"
            type="text"
            class="form-control <?= $cls('full_name') ?>"
            placeholder="Enter your full name"
            value="<?= e($old['full_name']) ?>"
            maxlength="100"
            autocomplete="name"
            required
        >

        <div class="invalid-feedback">
            <?= e($err['full_name'] ?? '') ?>
        </div>

    </div>


    <!-- Email -->

    <div class="mb-3">

        <label class="form-label" for="email">
            Email Address
        </label>

        <input
            id="email"
            name="email"
            type="email"
            class="form-control <?= $cls('email') ?>"
            placeholder="Enter your email"
            value="<?= e($old['email']) ?>"
            maxlength="100"
            autocomplete="off"
            required
        >

        <div class="invalid-feedback">
            <?= e($err['email'] ?? '') ?>
        </div>

    </div>


    <!-- Phone -->

    <div class="mb-3">

        <label class="form-label" for="phone">
            Phone Number
            <span class="text-muted">(Optional)</span>
        </label>

        <input
            id="phone"
            name="phone"
            type="tel"
            class="form-control <?= $cls('phone') ?>"
            placeholder="Enter your phone number"
            value="<?= e($old['phone']) ?>"
            autocomplete="tel"
        >

        <div class="invalid-feedback">
            <?= e($err['phone'] ?? '') ?>
        </div>

    </div>


    <!-- Password -->

    <div class="mb-3">

        <label class="form-label" for="password">
            Password
        </label>

        <input
            id="password"
            name="password"
            type="password"
            minlength="8"
            class="form-control <?= $cls('password') ?>"
            placeholder="Create a password"
            autocomplete="new-password"
            required
        >

        <div class="password-hint">
            At least 8 characters, with a letter and a number.
        </div>

        <div class="invalid-feedback">
            <?= e($err['password'] ?? '') ?>
        </div>

    </div>


    <!-- Confirm Password -->

    <div class="mb-4">

        <label class="form-label" for="password2">
            Confirm Password
        </label>

        <input
            id="password2"
            name="password2"
            type="password"
            class="form-control <?= $cls('password2') ?>"
            placeholder="Confirm your password"
            autocomplete="new-password"
            required
        >

        <div class="invalid-feedback">
            <?= e($err['password2'] ?? 'Passwords do not match.') ?>
        </div>

    </div>


    <!-- Register Button -->

    <button type="submit" class="btn btn-main w-100">

        <i class="bi bi-person-check-fill me-2"></i>

        Create My Account

    </button>


    <!-- Login Link -->

    <div class="register-login-link">

        Already have an account?

        <a href="login.php?next=<?= urlencode($next) ?>">
            Login Here
        </a>

    </div>


    <!-- Security -->

    <div class="register-security">

        <i class="bi bi-shield-check me-1"></i>

        Your information is protected and secure.

    </div>

</form>

</div>

</main>


<script>

// Instant Password Matching

document.getElementById('regform').addEventListener('submit', function (e) {

    var p = document.getElementById('password');

    var c = document.getElementById('password2');

    var bad = p.value !== c.value;

    c.classList.toggle('is-invalid', bad);

    if (bad) {

        e.preventDefault();

        c.nextElementSibling.textContent = 'Passwords do not match.';

    }

});

</script>


<?php include 'includes/footer.php'; ?>
```