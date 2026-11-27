<?php
/**
 * User Login Page (login.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors   = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $errors[] = 'Please enter both your username and password.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare(
            'SELECT id, username, password, role FROM users WHERE username = :username LIMIT 1'
        );
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password'])) {
            // Generic error message to prevent username enumeration
            $errors[] = 'Invalid username or password.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id']    = (int) $user['id'];
            $_SESSION['username']   = (string) $user['username'];
            $_SESSION['role']       = (string) $user['role'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            set_flash('success', 'Welcome back, ' . (string) $user['username'] . '!');
            redirect('index.php');
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div class="form-card">
        <div class="card-header">
            <h1>Sign In</h1>
            <p class="muted">Access your editorial workspace to create and manage posts.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul class="error-list">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="login.php" method="post" class="stack-form" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="login-username" class="form-label">Username</label>
                <input
                    type="text"
                    id="login-username"
                    name="username"
                    class="form-control"
                    required
                    autocomplete="username"
                    value="<?= e($username) ?>"
                    placeholder="Enter your username"
                >
            </div>

            <div class="form-group">
                <label for="login-password" class="form-label">Password</label>
                <input
                    type="password"
                    id="login-password"
                    name="password"
                    class="form-control"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                >
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </div>
        </form>

        <p class="auth-switch">
            Don&rsquo;t have an account? <a href="register.php">Register here</a>.
        </p>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
