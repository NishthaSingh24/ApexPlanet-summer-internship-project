<?php
/**
 * Authentication, Session Security, CSRF, Escaping, and RBAC Helpers
 */

declare(strict_types=1);

/**
 * Start a hardened PHP session if not already active.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

start_secure_session();

/**
 * Escape untrusted output for safe HTML rendering (XSS prevention).
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Get or generate the per-session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field for HTML forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify the submitted CSRF token on state-changing POST requests.
 * Terminates with HTTP 419 if missing or invalid.
 */
function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';

    if (!is_string($submitted) || !is_string($expected) || $expected === '' || !hash_equals($expected, $submitted)) {
        render_error(
            403,
            'Session Expired or Invalid Request',
            'Your security token is missing or invalid. Please go back, refresh the page, and try again.'
        );
    }
}

/**
 * Store a one-time flash notification in the session.
 */
function set_flash(string $type, string $message): void
{
    if (!isset($_SESSION['flashes']) || !is_array($_SESSION['flashes'])) {
        $_SESSION['flashes'] = [];
    }
    $_SESSION['flashes'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear all pending flash notifications.
 *
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Return the authenticated user's session data, or null for guests.
 *
 * @return array{id: int, username: string, role: string}|null
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['username']) || empty($_SESSION['role'])) {
        return null;
    }
    return [
        'id'       => (int) $_SESSION['user_id'],
        'username' => (string) $_SESSION['username'],
        'role'     => (string) $_SESSION['role'],
    ];
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/**
 * Redirect to a relative path and terminate execution.
 */
function redirect(string $path): never
{
    header('Location: ' . $path, true, 302);
    exit;
}

/**
 * Require an authenticated user; otherwise redirect to login.php.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to access that page.');
        redirect('login.php');
    }
}

/**
 * Require a specific user role; returns HTTP 403 if unauthorized.
 */
function require_role(string $role): void
{
    require_login();
    $user = current_user();
    if ($user === null || $user['role'] !== $role) {
        render_error(
            403,
            'Access Denied',
            'You do not have permission to access this resource.'
        );
    }
}

/**
 * Check whether the current user can edit or delete the given post.
 *
 * @param array{user_id: int|string} $post
 */
function can_modify(array $post): bool
{
    $user = current_user();
    if ($user === null) {
        return false;
    }
    if ($user['role'] === 'admin') {
        return true;
    }
    return (int) $post['user_id'] === $user['id'];
}

/**
 * Render a clean HTTP error page and terminate execution.
 */
function render_error(int $statusCode, string $title, string $message): never
{
    http_response_code($statusCode);
    $pageTitle = $statusCode . ' - ' . $title;
    include __DIR__ . '/header.php';
    ?>
    <section class="error-card" role="alert">
        <span class="error-code">HTTP <?= e((string) $statusCode) ?></span>
        <h1><?= e($title) ?></h1>
        <p><?= e($message) ?></p>
        <div class="error-actions">
            <a href="index.php" class="btn btn-primary">Return to Homepage</a>
        </div>
    </section>
    <?php
    include __DIR__ . '/footer.php';
    exit;
}
