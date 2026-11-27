<?php
/**
 * Create Blog Post (post_create.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$errors       = [];
$titleValue   = '';
$contentValue = '';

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
        $user = current_user();
        $pdo  = get_db();
        $stmt = $pdo->prepare(
            'INSERT INTO posts (title, content, user_id) VALUES (:title, :content, :user_id)'
        );
        $stmt->execute([
            ':title'   => $titleValue,
            ':content' => $contentValue,
            ':user_id' => $user['id'],
        ]);

        set_flash('success', 'Your blog post has been published.');
        redirect('index.php');
    }
}

$pageTitle  = 'Create Post';
$formAction = 'post_create.php';
$submitLabel = 'Publish Post';

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Create New Post</h1>
    <p class="muted">Write and publish a new article. Content is stored and displayed as plain text.</p>
</div>

<?php
include __DIR__ . '/includes/post_form.php';
include __DIR__ . '/includes/footer.php';
?>
