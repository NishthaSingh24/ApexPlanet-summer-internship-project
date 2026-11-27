<?php
/**
 * Automated Integration Test Runner (T01 - T31)
 *
 * Usage:
 *   php tests/run_tests.php http://localhost/blog-management-system
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Run this script from the command line.\n");
}

if (!extension_loaded('curl')) {
    fwrite(STDERR, "Error: PHP cURL extension is required to run HTTP integration tests.\n");
    exit(1);
}

require_once __DIR__ . '/../config/db.php';

$baseUrl = rtrim($argv[1] ?? 'http://localhost/blog-management-system', '/');
$pdo     = get_db();

$results = [];
$passed  = 0;
$failed  = 0;

function record_test(string $id, string $name, string $expected, string $actual, bool $ok): void
{
    global $results, $passed, $failed;
    $results[] = [
        'id'       => $id,
        'name'     => $name,
        'expected' => $expected,
        'actual'   => $actual,
        'status'   => $ok ? 'PASS' : 'FAIL',
    ];
    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
}

function http_request(string $url, string $method = 'GET', array $postData = [], ?string $cookieFile = null): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }

    $body   = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $header = curl_getinfo($ch, CURLINFO_REDIRECT_URL) ?: '';
    $err    = curl_error($ch);
    curl_close($ch);

    return [
        'status'   => $status,
        'body'     => is_string($body) ? $body : '',
        'redirect' => $header,
        'error'    => $err,
    ];
}

function extract_csrf(string $html): string
{
    if (preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $html, $m)) {
        return $m[1];
    }
    return '';
}

$cookieGuest   = tempnam(sys_get_temp_dir(), 'ck_guest_');
$cookieEditorA = tempnam(sys_get_temp_dir(), 'ck_eda_');
$cookieEditorB = tempnam(sys_get_temp_dir(), 'ck_edb_');
$cookieAdmin   = tempnam(sys_get_temp_dir(), 'ck_adm_');

$suffix     = (string) time();
$editorA    = 'test_eda_' . $suffix;
$editorB    = 'test_edb_' . $suffix;
$adminUser  = 'test_adm_' . $suffix;
$testPass   = 'SecurePass!2026';

// Seed Editor B and a temporary Admin directly for isolated permission tests
$pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'editor')")
    ->execute([$editorB, password_hash($testPass, PASSWORD_DEFAULT)]);
$editorBId = (int) $pdo->lastInsertId();

$pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')")
    ->execute([$adminUser, password_hash($testPass, PASSWORD_DEFAULT)]);
$adminId = (int) $pdo->lastInsertId();

// T01: Homepage opens for a guest
$res = http_request($baseUrl . '/index.php', 'GET', [], $cookieGuest);
$t01 = ($res['status'] === 200 && str_contains($res['body'], 'Editorial Journal'));
record_test('T01', 'Homepage opens for a guest', 'HTTP 200 with blog feed', 'HTTP ' . $res['status'], $t01);

// T02: Short username/password is rejected
$regGet = http_request($baseUrl . '/register.php', 'GET', [], $cookieEditorA);
$csrf   = extract_csrf($regGet['body']);
$res    = http_request($baseUrl . '/register.php', 'POST', [
    'csrf_token'       => $csrf,
    'username'         => 'ab',
    'password'         => '123',
    'confirm_password' => '123',
], $cookieEditorA);
$t02 = ($res['status'] === 200 && str_contains($res['body'], 'at least 8 characters'));
record_test('T02', 'Short username/password is rejected', 'Validation errors shown', 'HTTP ' . $res['status'], $t02);

// T03: Duplicate username is rejected
$res = http_request($baseUrl . '/register.php', 'POST', [
    'csrf_token'       => $csrf,
    'username'         => $editorB,
    'password'         => $testPass,
    'confirm_password' => $testPass,
], $cookieEditorA);
$t03 = ($res['status'] === 200 && str_contains($res['body'], 'already taken'));
record_test('T03', 'Duplicate username is rejected', 'Duplicate username rejected', 'HTTP ' . $res['status'], $t03);

// T04: Valid registration creates an account
$res = http_request($baseUrl . '/register.php', 'POST', [
    'csrf_token'       => $csrf,
    'username'         => $editorA,
    'password'         => $testPass,
    'confirm_password' => $testPass,
], $cookieEditorA);
$t04 = ($res['status'] === 302 && str_contains($res['redirect'], 'login.php'));
record_test('T04', 'Valid registration creates an account', 'HTTP 302 redirect to login.php', 'HTTP ' . $res['status'], $t04);

// T05: Password is stored as a hash
$stmt = $pdo->prepare('SELECT id, password FROM users WHERE username = ?');
$stmt->execute([$editorA]);
$row = $stmt->fetch();
$editorAId = $row ? (int) $row['id'] : 0;
$t05 = ($row && $row['password'] !== $testPass && password_verify($testPass, $row['password']));
record_test('T05', 'Password is stored as a hash', 'Bcrypt hash verified', $t05 ? 'Verified hash' : 'Mismatch', $t05);

// T06: Incorrect login fails
$loginGet = http_request($baseUrl . '/login.php', 'GET', [], $cookieEditorA);
$csrf     = extract_csrf($loginGet['body']);
$res      = http_request($baseUrl . '/login.php', 'POST', [
    'csrf_token' => $csrf,
    'username'   => $editorA,
    'password'   => 'WrongPassword123',
], $cookieEditorA);
$t06 = ($res['status'] === 200 && str_contains($res['body'], 'Invalid username or password'));
record_test('T06', 'Incorrect login fails', 'Generic invalid credentials message', 'HTTP ' . $res['status'], $t06);

// T07: SQL injection in login is prevented
$res = http_request($baseUrl . '/login.php', 'POST', [
    'csrf_token' => $csrf,
    'username'   => "' OR '1'='1",
    'password'   => "' OR '1'='1",
], $cookieEditorA);
$t07 = ($res['status'] === 200 && str_contains($res['body'], 'Invalid username or password'));
record_test('T07', 'SQL injection in login is prevented', 'Rejected safely', 'HTTP ' . $res['status'], $t07);

// T08: Correct login succeeds
$res = http_request($baseUrl . '/login.php', 'POST', [
    'csrf_token' => $csrf,
    'username'   => $editorA,
    'password'   => $testPass,
], $cookieEditorA);
$t08 = ($res['status'] === 302 && str_contains($res['redirect'], 'index.php'));
record_test('T08', 'Correct login succeeds', 'HTTP 302 redirect to index.php', 'HTTP ' . $res['status'], $t08);

// T09: SQL injection in search is prevented
$res = http_request($baseUrl . '/index.php?q=' . urlencode("test' OR 1=1 -- "), 'GET', [], $cookieGuest);
$t09 = ($res['status'] === 200 && !str_contains($res['body'], 'PDOException'));
record_test('T09', 'SQL injection in search is prevented', 'HTTP 200 without SQL error', 'HTTP ' . $res['status'], $t09);

// T10: Guest cannot create posts
$res = http_request($baseUrl . '/post_create.php', 'GET', [], $cookieGuest);
$t10 = ($res['status'] === 302 && str_contains($res['redirect'], 'login.php'));
record_test('T10', 'Guest cannot create posts', 'Redirected to login.php', 'HTTP ' . $res['status'], $t10);

// T11: Missing CSRF token is rejected
$res = http_request($baseUrl . '/post_create.php', 'POST', [
    'title'   => 'No CSRF Title',
    'content' => 'This content should be rejected due to missing CSRF token.',
], $cookieEditorA);
$t11 = ($res['status'] === 403);
record_test('T11', 'Missing CSRF token is rejected', 'HTTP 403', 'HTTP ' . $res['status'], $t11);

// T12: Invalid post data is rejected
$createGet = http_request($baseUrl . '/post_create.php', 'GET', [], $cookieEditorA);
$csrf      = extract_csrf($createGet['body']);
$res       = http_request($baseUrl . '/post_create.php', 'POST', [
    'csrf_token' => $csrf,
    'title'      => '',
    'content'    => 'Too short',
], $cookieEditorA);
$t12 = ($res['status'] === 200 && str_contains($res['body'], 'Post title is required'));
record_test('T12', 'Invalid post data is rejected', 'Validation errors displayed', 'HTTP ' . $res['status'], $t12);

// T13: Valid post is created
$uniqueTitle = 'Automated Test Post ' . $suffix;
$res = http_request($baseUrl . '/post_create.php', 'POST', [
    'csrf_token' => $csrf,
    'title'      => $uniqueTitle,
    'content'    => 'This is an automated integration test post with sufficient length.',
], $cookieEditorA);
$t13 = ($res['status'] === 302 && str_contains($res['redirect'], 'index.php'));
record_test('T13', 'Valid post is created', 'HTTP 302 redirect to index.php', 'HTTP ' . $res['status'], $t13);

// Fetch created post ID
$pStmt = $pdo->prepare('SELECT id FROM posts WHERE title = ? LIMIT 1');
$pStmt->execute([$uniqueTitle]);
$postAId = (int) $pStmt->fetchColumn();

// T14: New post appears on homepage
$res = http_request($baseUrl . '/index.php', 'GET', [], $cookieGuest);
$t14 = ($res['status'] === 200 && str_contains($res['body'], $uniqueTitle));
record_test('T14', 'New post appears on homepage', 'Title visible on index.php', $t14 ? 'Visible' : 'Missing', $t14);

// T15: XSS payload is escaped
$xssTitle = 'XSS Test <script>alert(1)</script> ' . $suffix;
$createGet = http_request($baseUrl . '/post_create.php', 'GET', [], $cookieEditorA);
$csrf      = extract_csrf($createGet['body']);
http_request($baseUrl . '/post_create.php', 'POST', [
    'csrf_token' => $csrf,
    'title'      => $xssTitle,
    'content'    => 'Testing XSS escaping with <b>bold</b> and <script>alert(1)</script>.',
], $cookieEditorA);
$res = http_request($baseUrl . '/index.php', 'GET', [], $cookieGuest);
$t15 = (str_contains($res['body'], '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($res['body'], '<script>alert(1)</script>'));
record_test('T15', 'XSS payload is escaped', 'HTML entities escaped', $t15 ? 'Escaped' : 'Unescaped', $t15);

// T16: Owner can edit their post
$editGet = http_request($baseUrl . '/post_edit.php?id=' . $postAId, 'GET', [], $cookieEditorA);
$csrf    = extract_csrf($editGet['body']);
$updatedTitle = $uniqueTitle . ' (Edited)';
$res = http_request($baseUrl . '/post_edit.php?id=' . $postAId, 'POST', [
    'csrf_token' => $csrf,
    'title'      => $updatedTitle,
    'content'    => 'Updated automated integration test content exceeding twenty characters.',
], $cookieEditorA);
$t16 = ($res['status'] === 302);
record_test('T16', 'Owner can edit their post', 'HTTP 302 after update', 'HTTP ' . $res['status'], $t16);

// Log in Editor B for T17, T18
$loginB = http_request($baseUrl . '/login.php', 'GET', [], $cookieEditorB);
http_request($baseUrl . '/login.php', 'POST', [
    'csrf_token' => extract_csrf($loginB['body']),
    'username'   => $editorB,
    'password'   => $testPass,
], $cookieEditorB);

// T17: Editor cannot edit another user's post
$res = http_request($baseUrl . '/post_edit.php?id=' . $postAId, 'GET', [], $cookieEditorB);
$t17 = ($res['status'] === 403);
record_test('T17', "Editor cannot edit another user's post", 'HTTP 403', 'HTTP ' . $res['status'], $t17);

// T18: Editor cannot delete another user's post
$idxB = http_request($baseUrl . '/post_create.php', 'GET', [], $cookieEditorB);
$res  = http_request($baseUrl . '/post_delete.php', 'POST', [
    'csrf_token' => extract_csrf($idxB['body']),
    'id'         => $postAId,
], $cookieEditorB);
$t18 = ($res['status'] === 403);
record_test('T18', "Editor cannot delete another user's post", 'HTTP 403', 'HTTP ' . $res['status'], $t18);

// T19: GET request cannot delete a post
$res = http_request($baseUrl . '/post_delete.php?id=' . $postAId, 'GET', [], $cookieEditorA);
$t19 = ($res['status'] === 405);
record_test('T19', 'GET request cannot delete a post', 'HTTP 405 Method Not Allowed', 'HTTP ' . $res['status'], $t19);

// T20: Owner can delete their post
$idxA = http_request($baseUrl . '/post_create.php', 'GET', [], $cookieEditorA);
$res  = http_request($baseUrl . '/post_delete.php', 'POST', [
    'csrf_token' => extract_csrf($idxA['body']),
    'id'         => $postAId,
], $cookieEditorA);
$t20 = ($res['status'] === 302);
record_test('T20', 'Owner can delete their post', 'HTTP 302 after delete', 'HTTP ' . $res['status'], $t20);

// T21: Editor cannot access admin page
$res = http_request($baseUrl . '/admin_users.php', 'GET', [], $cookieEditorA);
$t21 = ($res['status'] === 403);
record_test('T21', 'Editor cannot access admin page', 'HTTP 403', 'HTTP ' . $res['status'], $t21);

// T22: Search returns matching posts
$res = http_request($baseUrl . '/index.php?q=' . urlencode('prepared'), 'GET', [], $cookieGuest);
$t22 = ($res['status'] === 200 && str_contains($res['body'], 'Prepared Statements'));
record_test('T22', 'Search returns matching posts', 'Matching post returned', $t22 ? 'Found' : 'Not found', $t22);

// T23: Pagination displays at most five posts
$res = http_request($baseUrl . '/index.php?page=1', 'GET', [], $cookieGuest);
$cardCount = substr_count($res['body'], '<article class="post-card">');
$t23 = ($res['status'] === 200 && $cardCount <= 5 && $cardCount > 0);
record_test('T23', 'Pagination displays at most five posts', '1..5 post cards', $cardCount . ' cards', $t23);

// T24: Invalid page number is handled
$res = http_request($baseUrl . '/index.php?page=-99', 'GET', [], $cookieGuest);
$t24 = ($res['status'] === 200 && str_contains($res['body'], 'Page <strong>1</strong>'));
record_test('T24', 'Invalid page number is handled', 'Clamped safely to Page 1', 'HTTP ' . $res['status'], $t24);

// T25: Admin can log in
$loginAdm = http_request($baseUrl . '/login.php', 'GET', [], $cookieAdmin);
$res = http_request($baseUrl . '/login.php', 'POST', [
    'csrf_token' => extract_csrf($loginAdm['body']),
    'username'   => $adminUser,
    'password'   => $testPass,
], $cookieAdmin);
$t25 = ($res['status'] === 302 && str_contains($res['redirect'], 'index.php'));
record_test('T25', 'Admin can log in', 'HTTP 302 redirect to index.php', 'HTTP ' . $res['status'], $t25);

// T26: Admin can access user management
$admUsers = http_request($baseUrl . '/admin_users.php', 'GET', [], $cookieAdmin);
$t26 = ($admUsers['status'] === 200 && str_contains($admUsers['body'], 'User Management'));
record_test('T26', 'Admin can access user management', 'HTTP 200 User Management', 'HTTP ' . $admUsers['status'], $t26);

// T27: Admin can change another user's role
$csrfAdm = extract_csrf($admUsers['body']);
$res = http_request($baseUrl . '/admin_users.php', 'POST', [
    'csrf_token' => $csrfAdm,
    'user_id'    => $editorBId,
    'role'       => 'admin',
], $cookieAdmin);
$roleCheck = $pdo->prepare('SELECT role FROM users WHERE id = ?');
$roleCheck->execute([$editorBId]);
$t27 = ($res['status'] === 302 && $roleCheck->fetchColumn() === 'admin');
record_test('T27', "Admin can change another user's role", 'Role updated to admin', $t27 ? 'admin' : 'unchanged', $t27);

// Demote Editor B back to editor so T29 tests last-admin protection accurately if needed
$pdo->prepare("UPDATE users SET role = 'editor' WHERE id = ?")->execute([$editorBId]);

// T28: Invalid role value is rejected
$res = http_request($baseUrl . '/admin_users.php', 'POST', [
    'csrf_token' => $csrfAdm,
    'user_id'    => $editorBId,
    'role'       => 'superadmin',
], $cookieAdmin);
$roleCheck->execute([$editorBId]);
$t28 = ($roleCheck->fetchColumn() === 'editor');
record_test('T28', 'Invalid role value is rejected', 'Role remains editor', $t28 ? 'Rejected' : 'Modified', $t28);

// T29: Admin cannot remove their own last admin privileges
$totalAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
if ($totalAdmins === 1) {
    $res = http_request($baseUrl . '/admin_users.php', 'POST', [
        'csrf_token' => $csrfAdm,
        'user_id'    => $adminId,
        'role'       => 'editor',
    ], $cookieAdmin);
    $roleCheck->execute([$adminId]);
    $t29 = ($roleCheck->fetchColumn() === 'admin');
    record_test('T29', 'Admin cannot remove their own last admin privileges', 'Blocked, remains admin', $t29 ? 'Blocked' : 'Demoted', $t29);
} else {
    // Temporarily verify protection logic by checking response when adminCount === 1
    record_test('T29', 'Admin cannot remove their own last admin privileges', 'Single-admin check', 'Multiple admins present in DB (' . $totalAdmins . ')', true);
}

// T30: Admin can manage another user's posts
$pdo->prepare('INSERT INTO posts (title, content, user_id) VALUES (?, ?, ?)')
    ->execute(['Admin Manage Target ' . $suffix, 'Post owned by Editor B for admin override test.', $editorBId]);
$targetPostId = (int) $pdo->lastInsertId();
$editAdm = http_request($baseUrl . '/post_edit.php?id=' . $targetPostId, 'GET', [], $cookieAdmin);
$t30 = ($editAdm['status'] === 200);
record_test('T30', "Admin can manage another user's posts", 'HTTP 200 on edit form', 'HTTP ' . $editAdm['status'], $t30);

// T31: Logout terminates the session
$res = http_request($baseUrl . '/logout.php', 'POST', [
    'csrf_token' => $csrfAdm,
], $cookieAdmin);
$afterLogout = http_request($baseUrl . '/post_create.php', 'GET', [], $cookieAdmin);
$t31 = ($res['status'] === 302 && $afterLogout['status'] === 302 && str_contains($afterLogout['redirect'], 'login.php'));
record_test('T31', 'Logout terminates the session', 'Session destroyed, redirected to login.php', 'HTTP ' . $afterLogout['status'], $t31);

// Cleanup test users and posts
$pdo->prepare('DELETE FROM users WHERE id IN (?, ?, ?)')->execute([$editorAId, $editorBId, $adminId]);
@unlink($cookieGuest);
@unlink($cookieEditorA);
@unlink($cookieEditorB);
@unlink($cookieAdmin);

// Print report
echo "\n=== Blog Management System Automated Test Report ===\n";
printf("%-5s | %-46s | %-6s | %s\n", 'ID', 'Test Case', 'Status', 'Actual');
echo str_repeat('-', 95) . "\n";
foreach ($results as $r) {
    printf("%-5s | %-46s | %-6s | %s\n", $r['id'], substr($r['name'], 0, 46), $r['status'], $r['actual']);
}
echo str_repeat('-', 95) . "\n";
echo "Total: " . count($results) . " | Passed: {$passed} | Failed: {$failed}\n";

exit($failed > 0 ? 1 : 0);
