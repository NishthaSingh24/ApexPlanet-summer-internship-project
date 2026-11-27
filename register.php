<?php
/**
 * User Registration Page (register.php)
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

    $username        = trim((string) ($_POST['username'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($username === '') {
        $errors[] = 'Username is required.';
    } elseif (!preg_match('/^[a-zA-Z0-9_-]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3 to 50 characters and contain only letters, numbers, underscores, or hyphens.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirmation password do not match.';
    }

    if (empty($errors)) {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);

        if ($stmt->fetch()) {
            $errors[] = 'That username is already taken. Please choose another.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                'INSERT INTO users (username, password, role) VALUES (:username, :password, :role)'
            );
            $insert->execute([
                ':username' => $username,
                ':password' => $hash,
                ':role'     => 'editor',
            ]);

            set_flash('success', 'Account created successfully! You can now log in.');
            redirect('login.php');
        }
    }
}

$pageTitle = 'Register';
include __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div class="form-card">
        <div class="card-header">
            <h1>Create an Account</h1>
            <p class="muted">Register as an editor to publish and manage your own blog posts.</p>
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

        <form action="register.php" method="post" class="stack-form" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="reg-username" class="form-label">Username</label>
                <input
                    type="text"
                    id="reg-username"
                    name="username"
                    class="form-control"
                    required
                    minlength="3"
                    maxlength="50"
                    autocomplete="username"
                    value="<?= e($username) ?>"
                    placeholder="e.g. jane_doe"
                >
                <div class="field-hint">
                    <span>3&ndash;50 characters: letters, numbers, underscores, or hyphens.</span>
                </div>
            </div>

            <div class="form-group">
                <label for="reg-password" class="form-label">Password</label>
                <input
                    type="password"
                    id="reg-password"
                    name="password"
                    class="form-control"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="At least 8 characters"
                >
            </div>

            <div class="form-group">
                <label for="reg-confirm" class="form-label">Confirm Password</label>
                <input
                    type="password"
                    id="reg-confirm"
                    name="confirm_password"
                    class="form-control"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Re-enter your password"
                >
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block">Create Account</button>
            </div>
        </form>

        <p class="auth-switch">
            Already have an account? <a href="login.php">Log in here</a>.
        </p>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
