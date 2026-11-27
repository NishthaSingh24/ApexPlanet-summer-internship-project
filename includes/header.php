<?php
/**
 * Shared Page Header and Role-Aware Navigation
 */

declare(strict_types=1);

$user      = current_user();
$flashes   = get_flashes();
$titleText = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' | Editorial Blog'
    : 'Editorial Blog — Blog Management System';
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titleText) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="index.php" class="brand">
            <span class="brand-mark" aria-hidden="true">EB</span>
            <span class="brand-text">Editorial Blog</span>
        </a>

        <button
            type="button"
            class="nav-toggle"
            aria-label="Toggle navigation menu"
            aria-expanded="false"
            aria-controls="primary-nav"
            data-nav-toggle
        >
            <span class="nav-toggle-bar"></span>
            <span class="nav-toggle-bar"></span>
            <span class="nav-toggle-bar"></span>
        </button>

        <nav id="primary-nav" class="primary-nav" aria-label="Main navigation">
            <ul class="nav-list">
                <li>
                    <a href="index.php" class="nav-link <?= ($currentScript === 'index.php' && empty($_GET['mine'])) ? 'is-active' : '' ?>">
                        Home
                    </a>
                </li>

                <?php if ($user === null): ?>
                    <li>
                        <a href="index.php#search-form" class="nav-link">Search</a>
                    </li>
                    <li>
                        <a href="login.php" class="nav-link <?= $currentScript === 'login.php' ? 'is-active' : '' ?>">
                            Login
                        </a>
                    </li>
                    <li>
                        <a href="register.php" class="nav-link nav-cta <?= $currentScript === 'register.php' ? 'is-active' : '' ?>">
                            Register
                        </a>
                    </li>
                <?php elseif ($user['role'] === 'admin'): ?>
                    <li>
                        <a href="index.php?all=1" class="nav-link <?= ($currentScript === 'index.php' && isset($_GET['all'])) ? 'is-active' : '' ?>">
                            All Posts
                        </a>
                    </li>
                    <li>
                        <a href="post_create.php" class="nav-link <?= $currentScript === 'post_create.php' ? 'is-active' : '' ?>">
                            Create Post
                        </a>
                    </li>
                    <li>
                        <a href="admin_users.php" class="nav-link <?= $currentScript === 'admin_users.php' ? 'is-active' : '' ?>">
                            Manage Users
                        </a>
                    </li>
                    <li class="nav-user">
                        <span class="user-badge" title="Signed in as Administrator">
                            <?= e($user['username']) ?> <span class="role-pill role-admin">Admin</span>
                        </span>
                    </li>
                    <li>
                        <form action="logout.php" method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-ghost btn-sm">Logout</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="index.php?mine=1" class="nav-link <?= ($currentScript === 'index.php' && !empty($_GET['mine'])) ? 'is-active' : '' ?>">
                            My Posts
                        </a>
                    </li>
                    <li>
                        <a href="post_create.php" class="nav-link <?= $currentScript === 'post_create.php' ? 'is-active' : '' ?>">
                            Create Post
                        </a>
                    </li>
                    <li class="nav-user">
                        <span class="user-badge" title="Signed in as Editor">
                            <?= e($user['username']) ?> <span class="role-pill role-editor">Editor</span>
                        </span>
                    </li>
                    <li>
                        <form action="logout.php" method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-ghost btn-sm">Logout</button>
                        </form>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main class="site-main">
    <div class="container">
        <?php if (!empty($flashes)): ?>
            <div class="flash-stack" aria-live="polite">
                <?php foreach ($flashes as $flash): ?>
                    <?php
                    $type = in_array($flash['type'], ['success', 'error', 'info'], true)
                        ? $flash['type']
                        : 'info';
                    ?>
                    <div class="alert alert-<?= e($type) ?>" role="alert">
                        <span><?= e($flash['message']) ?></span>
                        <button type="button" class="alert-close" aria-label="Dismiss notification" data-dismiss-alert>&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
