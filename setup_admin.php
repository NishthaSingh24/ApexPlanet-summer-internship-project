<?php
/**
 * One-Time First Administrator Setup (setup_admin.php)
 *
 * Security:
 * - Refuses to run if any administrator account already exists in `users`.
 * - Never ships a hardcoded or predictable default password.
 * - Can be run from CLI (`php setup_admin.php <username> <password>`) or browser
 *   before the first administrator is created.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$pdo        = get_db();
$adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

// CLI execution mode
if (PHP_SAPI === 'cli') {
    if ($adminCount > 0) {
        fwrite(STDERR, "Setup blocked: an administrator account already exists.\n");
        exit(1);
    }

    $username = trim((string) ($argv[1] ?? ''));
    $password = (string) ($argv[2] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_-]{3,50}$/', $username) || strlen($password) < 8) {
        fwrite(STDERR, "Usage: php setup_admin.php <username (3-50 chars)> <password (min 8 chars)>\n");
        exit(1);
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
    $check->execute([':username' => $username]);
    if ($check->fetch()) {
        fwrite(STDERR, "Error: username already exists.\n");
        exit(1);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO users (username, password, role) VALUES (:username, :password, 'admin')"
    );
    $stmt->execute([
        ':username' => $username,
        ':password' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    fwrite(STDOUT, "First administrator account '{$username}' created successfully.\n");
    exit(0);
}

// Web execution mode
require_once __DIR__ . '/includes/auth.php';

if ($adminCount > 0) {
    render_error(
        403,
        'Setup Already Completed',
        'An administrator account already exists. Please log in or use Manage Users.'
    );
}

$errors   = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username        = trim((string) ($_POST['username'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($username === '' || !preg_match('/^[a-zA-Z0-9_-]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3 to 50 characters (letters, numbers, underscores, or hyphens).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirmation password do not match.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $check->execute([':username' => $username]);
        if ($check->fetch()) {
            $errors[] = 'That username is already taken.';
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, password, role) VALUES (:username, :password, 'admin')"
            );
            $stmt->execute([
                ':username' => $username,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            set_flash('success', 'First administrator account created. Please log in.');
            redirect('login.php');
        }
    }
}

$pageTitle = 'First-Time Admin Setup';
include __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div class="form-card">
        <div class="card-header">
            <h1>Initial Admin Setup</h1>
            <p class="muted">Create the first administrator account. This page locks automatically once an admin exists.</p>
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

        <form action="setup_admin.php" method="post" class="stack-form" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="setup-username" class="form-label">Administrator Username</label>
                <input
                    type="text"
                    id="setup-username"
                    name="username"
                    class="form-control"
                    required
                    minlength="3"
                    maxlength="50"
                    value="<?= e($username) ?>"
                    placeholder="Choose an admin username"
                >
            </div>

            <div class="form-group">
                <label for="setup-password" class="form-label">Administrator Password</label>
                <input
                    type="password"
                    id="setup-password"
                    name="password"
                    class="form-control"
                    required
                    minlength="8"
                    placeholder="At least 8 characters"
                >
            </div>

            <div class="form-group">
                <label for="setup-confirm" class="form-label">Confirm Password</label>
                <input
                    type="password"
                    id="setup-confirm"
                    name="confirm_password"
                    class="form-control"
                    required
                    minlength="8"
                    placeholder="Re-enter password"
                >
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block">Create Administrator</button>
            </div>
        </form>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
