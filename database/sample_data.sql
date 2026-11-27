-- Blog Management System - Realistic Sample Data
-- Note: Sample editor accounts use bcrypt ($2y$10$) hashes.
-- No default admin account is seeded here; create the first administrator
-- using setup_admin.php (see README.md).

USE `blog`;

INSERT INTO `users` (`id`, `username`, `password`, `role`, `created_at`) VALUES
  (1, 'aarav_sharma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'editor', '2026-10-01 09:15:00'),
  (2, 'priya_nair',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'editor', '2026-10-03 14:30:00'),
  (3, 'rohan_verma',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'editor', '2026-10-05 11:00:00')
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);

INSERT INTO `posts` (`title`, `content`, `user_id`, `created_at`) VALUES
  (
    'Understanding PDO Prepared Statements in PHP 8',
    'SQL injection remains one of the most common web application vulnerabilities. Using PDO prepared statements separates SQL structure from user-supplied parameters so untrusted input is never interpreted as executable SQL.\n\nAlways disable emulated prepares with PDO::ATTR_EMULATE_PREPARES = false and enable PDO::ERRMODE_EXCEPTION for predictable error handling.',
    1,
    '2026-11-01 10:00:00'
  ),
  (
    'Designing Clean Editorial Interfaces with Modern CSS',
    'A readable blog prioritizes typography, generous whitespace, and clear visual hierarchy over flashy animations. By combining CSS custom properties with a restrained teal palette and subtle borders, articles remain comfortable to read on both 360px mobile screens and wide desktop monitors.',
    2,
    '2026-11-02 11:30:00'
  ),
  (
    'Why Output Escaping Matters: Preventing Stored XSS',
    'Whenever user-submitted content is rendered back into HTML, special characters like <, >, and quotes must be encoded using htmlspecialchars() with ENT_QUOTES and UTF-8. Treating blog posts as plain text ensures malicious script tags are displayed safely as literal text rather than executed by the browser.',
    1,
    '2026-11-04 09:45:00'
  ),
  (
    'Implementing CSRF Protection Without Frameworks',
    'Cross-Site Request Forgery tricks an authenticated user''s browser into submitting unintended state-changing requests. Generating a 32-byte cryptographically random token with random_bytes() and validating it via hash_equals() on every POST form protects login, logout, post creation, and deletion.',
    3,
    '2026-11-06 16:20:00'
  ),
  (
    'Database Indexing Strategies for Growing Blogs',
    'As a posts table grows to thousands of rows, sorting by created_at or filtering by user_id without indexes forces full table scans. Adding B-tree indexes on foreign keys and timestamp columns keeps pagination queries fast even as traffic scales.',
    2,
    '2026-11-08 13:10:00'
  ),
  (
    'Session Security Best Practices in PHP',
    'Secure sessions require more than calling session_start(). Always regenerate the session ID after login to prevent session fixation, set HttpOnly and SameSite=Lax cookie attributes, and destroy both server-side session data and the client cookie on logout.',
    1,
    '2026-11-10 08:50:00'
  ),
  (
    'Role-Based Access Control: Server-Side Enforcement',
    'Hiding an Edit or Delete button in the UI is a convenience for users, not a security boundary. Every state-changing endpoint must verify authentication and resource ownership on the server before touching the database, returning HTTP 403 when an editor attempts to modify another author''s post.',
    3,
    '2026-11-12 15:05:00'
  ),
  (
    'Pagination with LIMIT and OFFSET in MySQL',
    'Displaying five posts per page keeps the homepage scannable and reduces payload size. Calculating total matching rows first allows accurate page counts, boundary clamping for out-of-range page numbers, and seamless preservation of active search queries.',
    2,
    '2026-11-14 12:40:00'
  ),
  (
    'Password Hashing with Bcrypt and Argon2',
    'Storing plain-text or unsalted MD5 passwords puts every user at risk if a database backup leaks. PHP''s password_hash() automatically generates a strong random salt and embeds the algorithm cost, while password_verify() performs constant-time comparison during login.',
    1,
    '2026-11-16 17:15:00'
  ),
  (
    'Structuring Modular PHP Applications Without Frameworks',
    'Separating database configuration, authentication helpers, shared layout partials, and page controllers into dedicated directories makes plain PHP codebases easy to maintain, audit, and test without framework overhead.',
    3,
    '2026-11-18 10:25:00'
  ),
  (
    'Accessible Form Validation and User Feedback',
    'Good forms pair clear labels and inline validation hints with unambiguous server-side error summaries. Never rely solely on HTML5 required attributes, because attackers can bypass browser validation with curl or modified requests.',
    2,
    '2026-11-20 14:00:00'
  ),
  (
    'Preparing Your PHP & MySQL Project for Demonstration',
    'Before presenting an application, verify every user journey from guest browsing and search to editor CRUD operations and admin role management. Automated integration tests paired with manual responsive checks ensure nothing breaks during live evaluation.',
    1,
    '2026-11-22 18:30:00'
  );
