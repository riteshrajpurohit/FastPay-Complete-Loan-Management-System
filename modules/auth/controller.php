<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/db.php';

/**
 * Auth controller.
 *
 * Routes:
 * - ?module=auth&action=login          (GET)
 * - ?module=auth&action=login_submit   (POST)
 * - ?module=auth&action=register       (GET)
 * - ?module=auth&action=register_submit(POST)
 * - ?module=auth&action=logout         (GET)
 *
 * Self-registration creates CUSTOMER users only.
 */
function auth_handle(string $action): void
{
    switch ($action) {
        case 'register':
            auth_show_register();
            break;

        case 'register_submit':
            auth_handle_register_submit();
            break;

        case 'login':
            auth_show_login();
            break;

        case 'login_submit':
            auth_handle_login_submit();
            break;

        case 'logout':
            auth_handle_logout();
            break;

        default:
            auth_show_login();
            break;
    }
}

function auth_show_login(): void
{
    $layoutMinimal = true;
    $pageTitle = 'Login';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="auth-logo">
        <div class="logo-mark">ZP</div>
        <div class="logo-text">FastPay</div>
    </div>
    <div class="auth-title">Sign in to your account</div>
    <div class="auth-subtitle">Welcome back! Please enter your details.</div>
    <form class="stack" method="post" action="?module=auth&action=login_submit">
        <?= csrf_hidden_field(); ?>
        <div>
            <label for="email" class="form-label">Email</label>
            <input type="email" name="email" id="email" required>
        </div>
        <div>
            <label for="password" class="form-label">Password</label>
            <input type="password" name="password" id="password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Login</button>
    </form>
    <p class="mt-3 muted">
        No account?
        <a href="?module=auth&action=register">Register</a>
    </p>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

function auth_show_register(): void
{
    $layoutMinimal = true;
    $pageTitle = 'Register';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="auth-logo">
        <div class="logo-mark">ZP</div>
        <div class="logo-text">FastPay</div>
    </div>
    <div class="auth-title">Create an account</div>
    <div class="auth-subtitle">Enter your details to get started.</div>
    <form class="stack" method="post" action="?module=auth&action=register_submit">
        <?= csrf_hidden_field(); ?>
        <div>
            <label for="name" class="form-label">Full name</label>
            <input type="text" name="name" id="name" required>
        </div>
        <div>
            <label for="email" class="form-label">Email</label>
            <input type="email" name="email" id="email" required>
        </div>
        <div>
            <label for="mobile" class="form-label">Mobile</label>
            <input type="text" name="mobile" id="mobile" required>
        </div>
        <div>
            <label for="password" class="form-label">Password</label>
            <input type="password" name="password" id="password" required>
        </div>
        <div>
            <label for="password_confirm" class="form-label">Confirm Password</label>
            <input type="password" name="password_confirm" id="password_confirm" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Register</button>
    </form>
    <p class="mt-3 muted">
        Already have an account?
        <a href="?module=auth&action=login">Login</a>
    </p>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

function auth_handle_register_submit(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=auth&action=register');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    $errors = [];
    if ($name === '' || $email === '' || $mobile === '' || $password === '') {
        $errors[] = 'All fields are required.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!empty($errors)) {
        // For now, render simple error output.
        http_response_code(400);
        echo implode('<br>', array_map('h', $errors));
        exit;
    }

    // Check for existing user
    $existingStmt = DB::query(
        'SELECT id FROM users WHERE email = :email OR mobile = :mobile LIMIT 1',
        ['email' => $email, 'mobile' => $mobile]
    );
    if ($existingStmt->fetch()) {
        http_response_code(400);
        echo 'User with this email or mobile already exists.';
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    DB::query(
        'INSERT INTO users (name, email, mobile, password_hash, role, status) 
         VALUES (:name, :email, :mobile, :password_hash, :role, :status)',
        [
            'name'          => $name,
            'email'         => $email,
            'mobile'        => $mobile,
            'password_hash' => $passwordHash,
            'role'          => 'CUSTOMER',
            'status'        => 'ACTIVE',
        ]
    );

    $userId = (int) DB::getConnection()->lastInsertId();

    // Set success message and redirect to login
    $_SESSION['flash'] = 'Registration successful! Please login to continue.';
    header('Location: ?module=auth&action=login');
    exit;
}

function auth_handle_login_submit(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=auth&action=login');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = DB::query(
        'SELECT id, name, email, mobile, password_hash, role, status 
         FROM users WHERE email = :email LIMIT 1',
        ['email' => $email]
    );
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'ACTIVE' || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo 'Invalid credentials or account blocked.';
        exit;
    }

    auth_login([
        'id'   => (int) $user['id'],
        'role' => (string) $user['role'],
        'name' => (string) $user['name'],
    ]);

    // Simple role-based landing
    switch ($user['role']) {
        case 'ADMIN':
            header('Location: ?module=admin&action=index');
            break;
        case 'LENDER':
            header('Location: ?module=lender&action=index');
            break;
        case 'CUSTOMER':
        default:
            header('Location: ?module=customer&action=index');
            break;
    }
    exit;
}

function auth_handle_logout(): void
{
    auth_logout();
    header('Location: ?module=auth&action=login');
    exit;
}


