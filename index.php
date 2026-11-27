<?php
/**
 * Homepage – Blog Feed, Search, and Pagination (index.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pdo     = get_db();
$user    = current_user();
$perPage = 5;

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$mineOnly    = ($user !== null && isset($_GET['mine']) && $_GET['mine'] === '1');

// Build WHERE clause dynamically with prepared statement parameters
$conditions = [];
$params     = [];

if ($mineOnly) {
    $conditions[]       = 'posts.user_id = :mine_user_id';
    $params[':mine_user_id'] = $user['id'];
}

if ($searchQuery !== '') {
    $escapedTerm = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $searchQuery);
    $likePattern = '%' . $escapedTerm . '%';
    $conditions[]          = '(posts.title LIKE :q_title OR posts.content LIKE :q_content)';
    $params[':q_title']    = $likePattern;
    $params[':q_content']  = $likePattern;
}

$whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Count total matching posts
$countSql  = "SELECT COUNT(*) FROM posts {$whereSql}";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalPosts = (int) $countStmt->fetchColumn();

$totalPages = $totalPosts > 0 ? (int) ceil($totalPosts / $perPage) : 1;

// Validate and clamp requested page number
$rawPage     = $_GET['page'] ?? '1';
$parsedPage  = filter_var($rawPage, FILTER_VALIDATE_INT);
$currentPage = ($parsedPage !== false && $parsedPage >= 1) ? $parsedPage : 1;
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}

$offset = ($currentPage - 1) * $perPage;

// Fetch paginated posts with author username
$listSql = "
    SELECT
        posts.id,
        posts.title,
        posts.content,
        posts.user_id,
        posts.created_at,
        users.username AS author_username
    FROM posts
    INNER JOIN users ON posts.user_id = users.id
    {$whereSql}
    ORDER BY posts.created_at DESC, posts.id DESC
    LIMIT :limit OFFSET :offset
";

$listStmt = $pdo->prepare($listSql);
foreach ($params as $key => $val) {
    $listStmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$posts = $listStmt->fetchAll();

/**
 * Helper to build pagination URLs preserving active search and filter parameters.
 */
function build_page_url(int $page, string $searchQuery, bool $mineOnly): string
{
    $query = ['page' => $page];
    if ($searchQuery !== '') {
        $query['q'] = $searchQuery;
    }
    if ($mineOnly) {
        $query['mine'] = '1';
    }
    return 'index.php?' . http_build_query($query);
}

$startRecord = $totalPosts > 0 ? $offset + 1 : 0;
$endRecord   = min($offset + count($posts), $totalPosts);

$pageTitle = $mineOnly ? 'My Posts' : 'Latest Articles';
include __DIR__ . '/includes/header.php';
?>

<section class="hero-bar">
    <div class="hero-copy">
        <h1><?= $mineOnly ? 'My Published Posts' : 'Editorial Journal' ?></h1>
        <p class="muted">
            <?= $mineOnly
                ? 'Manage, update, or remove articles you have authored.'
                : 'Read, search, and explore articles published by our editorial community.' ?>
        </p>
    </div>
    <?php if ($user !== null): ?>
        <div class="hero-actions">
            <a href="post_create.php" class="btn btn-primary">+ New Post</a>
        </div>
    <?php endif; ?>
</section>

<section class="search-section" aria-label="Search blog posts">
    <form id="search-form" action="index.php" method="get" class="search-form">
        <?php if ($mineOnly): ?>
            <input type="hidden" name="mine" value="1">
        <?php endif; ?>
        <div class="search-input-wrap">
            <label for="search-input" class="sr-only">Search posts by title or content</label>
            <input
                type="search"
                id="search-input"
                name="q"
                class="form-control search-input"
                value="<?= e($searchQuery) ?>"
                placeholder="Search articles by title or content..."
            >
        </div>
        <div class="search-buttons">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($searchQuery !== ''): ?>
                <a href="<?= $mineOnly ? 'index.php?mine=1' : 'index.php' ?>" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="results-meta">
        <?php if ($totalPosts > 0): ?>
            <span>
                Showing <strong><?= e((string) $startRecord) ?>&ndash;<?= e((string) $endRecord) ?></strong>
                of <strong><?= e((string) $totalPosts) ?></strong>
                <?= $totalPosts === 1 ? 'post' : 'posts' ?>
                (Page <strong><?= e((string) $currentPage) ?></strong> of <strong><?= e((string) $totalPages) ?></strong>)
            </span>
        <?php else: ?>
            <span>0 posts found</span>
        <?php endif; ?>

        <?php if ($searchQuery !== ''): ?>
            <span class="search-badge">
                Filtered by: &ldquo;<?= e($searchQuery) ?>&rdquo;
            </span>
        <?php endif; ?>
    </div>
</section>

<?php if (empty($posts)): ?>
    <section class="empty-state">
        <h2>No posts found</h2>
        <?php if ($searchQuery !== ''): ?>
            <p>No articles matched your search for &ldquo;<?= e($searchQuery) ?>&rdquo;.</p>
            <a href="<?= $mineOnly ? 'index.php?mine=1' : 'index.php' ?>" class="btn btn-secondary">Reset Search</a>
        <?php elseif ($mineOnly): ?>
            <p>You have not published any posts yet.</p>
            <a href="post_create.php" class="btn btn-primary">Write Your First Post</a>
        <?php else: ?>
            <p>No blog posts have been published yet.</p>
            <?php if ($user !== null): ?>
                <a href="post_create.php" class="btn btn-primary">Publish the First Post</a>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="posts-feed" aria-label="Blog posts">
        <?php foreach ($posts as $post): ?>
            <article class="post-card">
                <header class="post-card-header">
                    <h2 class="post-title"><?= e($post['title']) ?></h2>
                    <div class="post-meta">
                        <span class="post-author">
                            By <strong><?= e($post['author_username']) ?></strong>
                        </span>
                        <span class="meta-sep" aria-hidden="true">&middot;</span>
                        <time datetime="<?= e(date('c', strtotime((string) $post['created_at']))) ?>">
                            <?= e(date('M j, Y \a\t g:i A', strtotime((string) $post['created_at']))) ?>
                        </time>
                    </div>
                </header>

                <div class="post-body">
                    <?= nl2br(e($post['content'])) ?>
                </div>

                <?php if (can_modify($post)): ?>
                    <footer class="post-card-actions">
                        <a href="post_edit.php?id=<?= e((string) $post['id']) ?>" class="btn btn-secondary btn-sm">
                            Edit
                        </a>
                        <form
                            action="post_delete.php"
                            method="post"
                            class="inline-form"
                            data-confirm-delete="Are you sure you want to delete &ldquo;<?= e($post['title']) ?>&rdquo;? This action cannot be undone."
                        >
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e((string) $post['id']) ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </footer>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($currentPage > 1): ?>
                <a href="<?= e(build_page_url($currentPage - 1, $searchQuery, $mineOnly)) ?>" class="page-link">
                    &laquo; Previous
                </a>
            <?php else: ?>
                <span class="page-link is-disabled" aria-disabled="true">&laquo; Previous</span>
            <?php endif; ?>

            <div class="page-numbers">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $currentPage): ?>
                        <span class="page-link is-active" aria-current="page"><?= e((string) $p) ?></span>
                    <?php else: ?>
                        <a href="<?= e(build_page_url($p, $searchQuery, $mineOnly)) ?>" class="page-link">
                            <?= e((string) $p) ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>

            <?php if ($currentPage < $totalPages): ?>
                <a href="<?= e(build_page_url($currentPage + 1, $searchQuery, $mineOnly)) ?>" class="page-link">
                    Next &raquo;
                </a>
            <?php else: ?>
                <span class="page-link is-disabled" aria-disabled="true">Next &raquo;</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
