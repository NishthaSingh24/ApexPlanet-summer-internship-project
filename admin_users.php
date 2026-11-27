<?php
/**
 * Administrator User Management (admin_users.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_role('admin');

$pdo          = get_db();
$currentAdmin = current_user();
$allowedRoles = ['admin', 'editor'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $targetUserId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $newRole      = trim((string) ($_POST['role'] ?? ''));

    if (!$targetUserId || $targetUserId <= 0) {
        set_flash('error', 'Invalid user ID specified.');
        redirect('admin_users.php');
    }

    if (!in_array($newRole, $allowedRoles, true)) {
        http_response_code(400);
        set_flash('error', 'Invalid role value. Allowed roles are "admin" and "editor".');
        redirect('admin_users.php');
    }

    $userStmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = :id LIMIT 1');
    $userStmt->execute([':id' => $targetUserId]);
    $targetUser = $userStmt->fetch();

    if (!$targetUser) {
        set_flash('error', 'The selected user could not be found.');
        redirect('admin_users.php');
    }

    // Prevent removing the last administrator's privileges
    if ((string) $targetUser['role'] === 'admin' && $newRole !== 'admin') {
        $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($adminCount <= 1) {
            set_flash(
                'error',
                'Action blocked: you cannot remove the last administrator\'s privileges.'
            );
            redirect('admin_users.php');
        }
    }

    if ((string) $targetUser['role'] === $newRole) {
        set_flash('info', 'No changes made: user already has the "' . $newRole . '" role.');
        redirect('admin_users.php');
    }

    $updateStmt = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
    $updateStmt->execute([
        ':role' => $newRole,
        ':id'   => $targetUserId,
    ]);

    // Keep current admin's session role synchronized if they demoted themselves (when another admin exists)
    if ($currentAdmin !== null && (int) $targetUser['id'] === $currentAdmin['id']) {
        $_SESSION['role'] = $newRole;
    }

    set_flash(
        'success',
        sprintf('Updated role for "%s" to "%s".', (string) $targetUser['username'], $newRole)
    );
    redirect('admin_users.php');
}

$users = $pdo->query(
    'SELECT id, username, role, created_at FROM users ORDER BY id ASC'
)->fetchAll();

$pageTitle = 'Manage Users';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>User Management</h1>
    <p class="muted">View registered accounts and manage administrator and editor permissions.</p>
</div>

<section class="table-card" aria-label="Registered users">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Username</th>
                    <th scope="col">Current Role</th>
                    <th scope="col">Registered</th>
                    <th scope="col">Change Role</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="5">No users found in the database.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $row): ?>
                        <tr>
                            <td>#<?= e((string) $row['id']) ?></td>
                            <td>
                                <strong><?= e($row['username']) ?></strong>
                                <?php if ($currentAdmin !== null && (int) $row['id'] === $currentAdmin['id']): ?>
                                    <span class="muted">(You)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="role-pill <?= $row['role'] === 'admin' ? 'role-admin' : 'role-editor' ?>">
                                    <?= e(ucfirst((string) $row['role'])) ?>
                                </span>
                            </td>
                            <td>
                                <?= e(date('M j, Y', strtotime((string) $row['created_at']))) ?>
                            </td>
                            <td>
                                <form action="admin_users.php" method="post" class="role-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= e((string) $row['id']) ?>">
                                    <label for="role-<?= e((string) $row['id']) ?>" class="sr-only">
                                        Role for <?= e($row['username']) ?>
                                    </label>
                                    <select
                                        id="role-<?= e((string) $row['id']) ?>"
                                        name="role"
                                        class="form-control role-select"
                                    >
                                        <option value="editor" <?= $row['role'] === 'editor' ? 'selected' : '' ?>>Editor</option>
                                        <option value="admin" <?= $row['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    </select>
                                    <button type="submit" class="btn btn-secondary btn-sm">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
