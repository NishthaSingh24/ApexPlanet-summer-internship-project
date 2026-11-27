<?php
/**
 * CSRF-Protected Logout Handler (logout.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    render_error(405, 'Method Not Allowed', 'Logout must be submitted via a POST request.');
}

verify_csrf();

// Unset all session variables
$_SESSION = [];

// Expire the session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}

session_destroy();

redirect('index.php');
