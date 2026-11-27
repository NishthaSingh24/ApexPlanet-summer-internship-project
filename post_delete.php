<?php
/**
 * Delete Blog Post (post_delete.php)
 * POST-only, CSRF-protected, ownership/admin verified.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    render_error(405, 'Method Not Allowed', 'Deleting a post requires a POST request.');
}

require_login();
verify_csrf();

$postId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$postId || $postId <= 0) {
    render_error(404, 'Post Not Found', 'The requested blog post could not be found.');
}

$pdo  = get_db();
$stmt = $pdo->prepare('SELECT id, user_id FROM posts WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $postId]);
$post = $stmt->fetch();

if (!$post) {
    render_error(404, 'Post Not Found', 'The requested blog post does not exist or has already been deleted.');
}

if (!can_modify($post)) {
    render_error(403, 'Access Denied', 'You do not have permission to delete this blog post.');
}

$delete = $pdo->prepare('DELETE FROM posts WHERE id = :id');
$delete->execute([':id' => $postId]);

set_flash('success', 'Blog post deleted successfully.');
redirect('index.php');
