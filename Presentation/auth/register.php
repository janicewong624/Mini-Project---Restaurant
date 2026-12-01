<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!empty($_SESSION['role']) && !empty($_SESSION['userID'])) {
    header('Location: ../../index.php');
    exit;
}

$restaurantName = 'DineNest Restaurant';
$role = $_SESSION['role'] ?? null;
$name = $_SESSION['name'] ?? '';
$base = '../../';
$e = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$postValue = static fn(string $key): string => isset($_POST[$key]) && is_string($_POST[$key])
    ? $_POST[$key]
    : '';
$errors = [
    'invalid_csrf' => 'Your session expired. Please try again.',
    'empty_fields' => 'Please fill in all required fields.',
    'invalid_name' => 'Please enter a name with at least 2 characters.',
    'invalid_email' => 'Please enter a valid email address.',
    'invalid_phone' => 'Please enter a valid phone number.',
    'weak_password' => 'Password must be at least 8 characters and contain letters and numbers.',
    'password_mismatch' => 'Your passwords do not match.',
    'terms_required' => 'Please accept the Terms & Conditions and Privacy Policy.',
    'email_exists' => 'This email is already registered. Please sign in or use another email.',
];
$errorCode = is_string($_GET['error'] ?? null) ? $_GET['error'] : '';
$error = $errors[$errorCode] ?? '';

if (empty($_SESSION['auth_csrf'])) {
    $_SESSION['auth_csrf'] = bin2hex(random_bytes(32));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!is_string($_POST['csrf_token'] ?? null)
        || !hash_equals($_SESSION['auth_csrf'], $_POST['csrf_token'])) {
        header('Location: register.php?error=invalid_csrf');
        exit;
    }

    require_once __DIR__ . '/../../Business/AuthService.php';
    $service = new AuthService();
    $result = $service->register(
        $postValue('full_name'),
        $postValue('email'),
        $postValue('phone'),
        $postValue('password'),
        $postValue('confirm_password'),
        $postValue('terms') === 'accepted'
    );

    if (!$result['success']) {
        header('Location: register.php?error=' . rawurlencode($result['error']));
        exit;
    }

    header('Location: login.php?registered=success');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account | <?= $e($restaurantName) ?></title>
    <link rel="icon" type="image/png" href="../../Assets/images/favicon.png">
    <link rel="stylesheet" href="../../Assets/css/style.css">
    <link rel="stylesheet" href="../../Assets/css/auth.css">
</head>
<body class="auth-page">
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="auth-main">
    <section class="auth-card auth-card-register" aria-labelledby="form-title">
        <header class="auth-brand">
            <img class="auth-brand-logo" src="../../Assets/images/favicon.png" alt="" aria-hidden="true">
            <p class="auth-eyebrow">DineNest Restaurant</p>
        </header>

        <div class="auth-heading">
            <h1 id="form-title">Create Your Account</h1>
            <p>Join us and enjoy a delightful dining experience.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= $e($error) ?></div>
        <?php endif; ?>

        <form action="register.php" method="post" id="register-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['auth_csrf']) ?>">

            <div class="form-group">
                <label class="field" for="full-name">Full Name</label>
                <input class="form-control" type="text" id="full-name" name="full_name"
                       placeholder="Enter your full name" autocomplete="name" minlength="2" required>
                <small class="auth-field-error" data-error-for="full-name"></small>
            </div>

            <div class="form-group">
                <label class="field" for="email">Email Address</label>
                <input class="form-control" type="email" id="email" name="email"
                       placeholder="you@example.com" autocomplete="email" required>
                <small class="auth-field-error" data-error-for="email"></small>
            </div>

            <div class="form-group">
                <label class="field" for="phone">Phone Number</label>
                <input class="form-control" type="tel" id="phone" name="phone"
                       placeholder="e.g. 0123456789" autocomplete="tel" required>
                <small class="auth-field-error" data-error-for="phone"></small>
            </div>

            <div class="form-group">
                <label class="field" for="password">Password</label>
                <div class="auth-password">
                    <input class="form-control" type="password" id="password" name="password"
                           placeholder="Create a password" autocomplete="new-password" required>
                    <button class="auth-toggle" type="button" data-toggle-password="password"
                            aria-label="Show password" aria-pressed="false">Show</button>
                </div>
                <small class="auth-hint">At least 8 characters, including letters and numbers.</small>
                <small class="auth-field-error" data-error-for="password"></small>
            </div>

            <div class="form-group">
                <label class="field" for="confirm-password">Confirm Password</label>
                <div class="auth-password">
                    <input class="form-control" type="password" id="confirm-password" name="confirm_password"
                           placeholder="Re-enter your password" autocomplete="new-password" required>
                    <button class="auth-toggle" type="button" data-toggle-password="confirm-password"
                            aria-label="Show password" aria-pressed="false">Show</button>
                </div>
                <small class="auth-field-error" data-error-for="confirm-password"></small>
            </div>

            <div class="auth-terms">
                <input type="checkbox" id="terms" name="terms" value="accepted" required>
                <label for="terms">I agree to the</label>
                <button type="button" class="policy-link" data-policy-dialog="terms-dialog">Terms &amp; Conditions</button>
                <span>and</span>
                <button type="button" class="policy-link" data-policy-dialog="privacy-dialog">Privacy Policy</button>
                <span>.</span>
            </div>
            <small class="auth-field-error" data-error-for="terms"></small>

            <button type="submit" class="auth-submit">Create Account <span aria-hidden="true">→</span></button>
        </form>

        <p class="auth-switch">Already have an account? <a href="login.php">Sign In</a></p>
        <a class="auth-home-link" href="../../index.php">Back to home</a>
    </section>
</main>

<dialog class="policy-dialog" id="terms-dialog" aria-labelledby="terms-dialog-title">
    <div class="policy-dialog-header">
        <h2 id="terms-dialog-title">Terms &amp; Conditions</h2>
        <button type="button" class="policy-dialog-close" data-close-policy aria-label="Close">×</button>
    </div>
    <div class="policy-dialog-content">
        <p>By creating an account and using the DineNest Restaurant system, you agree to the following terms.</p>

        <h3>1. Account Registration</h3>
        <ul>
            <li>Provide accurate and complete information when registering.</li>
            <li>Each email address may be registered only once.</li>
            <li>You are responsible for keeping your account credentials secure.</li>
        </ul>

        <h3>2. Account Security</h3>
        <ul>
            <li>Keep your login information confidential and do not share your password.</li>
            <li>Notify the restaurant administrator if you notice suspicious activity on your account.</li>
        </ul>

        <h3>3. System Use</h3>
        <ul>
            <li>Use the system for its intended restaurant-related purposes.</li>
            <li>Do not damage, disrupt, or misuse the system.</li>
            <li>Provide truthful information when using system features.</li>
        </ul>

        <h3>4. Account Suspension</h3>
        <p>DineNest Restaurant may suspend or terminate accounts that violate these terms or misuse the system.</p>

        <h3>5. Changes to These Terms</h3>
        <p>These terms may be updated when necessary. Please review them periodically.</p>

        <h3>6. Contact</h3>
        <p>For questions about these terms, contact the restaurant administrator.</p>
    </div>
    <button type="button" class="policy-dialog-action" data-close-policy>Close</button>
</dialog>

<dialog class="policy-dialog" id="privacy-dialog" aria-labelledby="privacy-dialog-title">
    <div class="policy-dialog-header">
        <h2 id="privacy-dialog-title">Privacy Policy</h2>
        <button type="button" class="policy-dialog-close" data-close-policy aria-label="Close">×</button>
    </div>
    <div class="policy-dialog-content">
        <p>This policy explains what information the DineNest Restaurant system handles and why.</p>

        <h3>Information We Collect</h3>
        <ul>
            <li><strong>Account details:</strong> your name, email address, phone number, and a password hash when you register. Your original password is not stored as readable text.</li>
            <li><strong>Orders:</strong> items ordered, quantities, order type, table selection where applicable, order time, total, and order status.</li>
            <li><strong>Payments:</strong> payment amount, method, and status recorded for an order. The restaurant system does not ask you to enter a card number or banking password.</li>
            <li><strong>Feedback:</strong> the rating and comments you choose to submit, associated with your account.</li>
            <li><strong>Session data:</strong> a session identifier used to keep you signed in and associate actions with your account.</li>
            <li><strong>Password reset data:</strong> a hashed, single-use reset token and its expiry time when you request a password reset.</li>
        </ul>

        <h3>How We Use Information</h3>
        <ul>
            <li>To create and maintain your account and authenticate sign-ins.</li>
            <li>To prepare and manage orders, tables, and payment records.</li>
            <li>To review feedback and operate, support, and protect the restaurant system.</li>
        </ul>

        <h3>Who Can Access Information</h3>
        <p>Authorized restaurant administrators may access account and transaction information when needed to manage customers, orders, payments, reports, or feedback. Information may also be disclosed when required by applicable law.</p>

        <h3>Storage and Security</h3>
        <p>Information is stored in the restaurant system's database. Passwords are hashed before storage. No online system can guarantee absolute security, so please keep your login credentials private and contact the restaurant administrator if you suspect unauthorized access.</p>

        <h3>Retention and Your Choices</h3>
        <p>Account, order, payment, and feedback records may be kept for restaurant operations and record-keeping. To request access to or correction or deletion of your personal information, contact the restaurant administrator. Some transaction records may need to be retained for operational or legal reasons.</p>

        <h3>Changes to This Policy</h3>
        <p>This policy may be updated when the system's data practices change. The latest version will be available on this page.</p>

        <h3>Contact</h3>
        <p>For privacy questions or requests, contact the restaurant administrator.</p>
    </div>
    <button type="button" class="policy-dialog-action" data-close-policy>Close</button>
</dialog>

<?php include __DIR__ . '/../includes/site_footer.php'; ?>
<script src="../../Assets/js/auth.js"></script>
</body>
</html>
