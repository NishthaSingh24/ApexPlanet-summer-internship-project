<?php
/**
 * Edit Blog Post (post_edit.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$postId || $postId <= 0) {
    render_error(404, 'Post Not Found', 'The requested blog post could not be found.');
}

$pdo  = get_db();
$stmt = $pdo->prepare('SELECT id, title, content, user_id, created_at FROM posts WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $postId]);
$post = $stmt->fetch();

if (!$post) {
    render_error(404, 'Post Not Found', 'The requested blog post does not exist or has been deleted.');
}

if (!can_modify($post)) {
    render_error(403, 'Access Denied', 'You do not have permission to edit this blog post.');
}

$errors       = [];
$titleValue   = (string) $post['title'];
$contentValue = (string) $post['content'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $titleValue   = trim((string) ($_POST['title'] ?? ''));
    $contentValue = trim((string) ($_POST['content'] ?? ''));

    $titleLen   = function_exists('mb_strlen') ? mb_strlen($titleValue, 'UTF-8') : strlen($titleValue);
    $contentLen = function_exists('mb_strlen') ? mb_strlen($contentValue, 'UTF-8') : strlen($contentValue);

    if ($titleValue === '') {
        $errors[] = 'Post title is required.';
    } elseif ($titleLen > 150) {
        $errors[] = 'Post title must not exceed 150 characters.';
    }

    if ($contentValue === '') {
        $errors[] = 'Post content is required.';
    } elseif ($contentLen < 20) {
        $errors[] = 'Post content must be at least 20 characters long.';
    }

    if (empty($errors)) {
        $update = $pdo->prepare(
            'UPDATE posts SET title = :title, content = :content WHERE id = :id'
        );
        $update->execute([
            ':title'   => $titleValue,
            ':content' => $contentValue,
            ':id'      => $postId,
        ]);

        set_flash('success', 'Blog post updated successfully.');
        redirect('index.php');
    }
}

$pageTitle   = 'Edit Post';
$formAction  = 'post_edit.php?id=' . $postId;
$submitLabel = 'Save Changes';

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Edit Post</h1>
    <p class="muted">Update your article below and save changes when ready.</p>
</div>

<?php
include __DIR__ . '/includes/post_form.php';
include __DIR__ . '/includes/footer.php';
?>
