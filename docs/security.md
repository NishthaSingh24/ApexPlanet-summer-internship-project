# Security Architecture & Authentication Workflow

## 1. Authentication Workflow

```mermaid
sequenceDiagram
    actor U as User
    participant L as login.php
    participant A as includes/auth.php
    participant DB as MySQL (users)

    U->>L: GET /login.php
    L->>A: csrf_token() via random_bytes(32)
    L-->>U: Render login form with CSRF token

    U->>L: POST /login.php (username, password, csrf_token)
    L->>A: verify_csrf() via hash_equals()
    L->>DB: SELECT id, username, password, role WHERE username = :u
    DB-->>L: User row
    L->>L: password_verify(password, hash)
    alt Invalid credentials
        L-->>U: Generic error ("Invalid username or password.")
    else Valid credentials
        L->>A: session_regenerate_id(true)
        L->>A: Store user_id, username, role in $_SESSION
        L-->>U: 302 Redirect to index.php
    end
```

## 2. Implemented Security Controls

| Control | Implementation |
|---|---|
| **SQL Injection Prevention** | All queries use PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`, `PDO::ERRMODE_EXCEPTION`). No user input is concatenated into SQL. |
| **XSS Prevention** | Output escaping helper `e()` wraps `htmlspecialchars($val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`. Blog content is plain text. |
| **CSRF Protection** | 256-bit `random_bytes(32)` token stored in `$_SESSION['csrf_token']`, verified via `hash_equals()` on all POST forms; returns HTTP `403` on failure. |
| **Password Security** | `password_hash($pw, PASSWORD_DEFAULT)` for storage and `password_verify()` for authentication. Hashes are never sent to the client. |
| **Session Security** | `HttpOnly`, `SameSite=Lax`, `Secure` (when HTTPS), `session.use_strict_mode=1`, ID regeneration on login, full cookie + session destruction on POST logout. |
| **RBAC & Ownership** | Server-side `require_login()`, `require_role('admin')`, and `can_modify($post)` checks returning HTTP `403` on unauthorized access. |
| **Last-Admin Protection** | `admin_users.php` blocks demotion of an admin when total admin count `<= 1`. |
| **HTTP Method Enforcement** | `logout.php` and `post_delete.php` reject non-POST requests with HTTP `405`. |
