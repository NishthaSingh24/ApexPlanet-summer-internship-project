# Blog Management System

A complete, security-focused Blog Management System built with **PHP 8+**, **MySQL/MariaDB (PDO)**, **HTML5**, **CSS3**, and **Vanilla JavaScript** for local deployment on **XAMPP**.

---

## 1. Project Overview

The Blog Management System is a database-driven editorial blogging platform supporting three distinct roles:
- **Guest / Visitor:** Read published posts, search by title/content, navigate paginated feeds, register, and log in.
- **Editor:** Create posts, filter "My Posts", edit and delete their own posts, and log out securely.
- **Administrator:** View and manage all posts across authors, access the User Management dashboard, and promote/demote user roles with last-admin protection.

## 2. Features

- **Role-Based Access Control (RBAC):** Server-enforced Guest, Editor, and Admin permissions.
- **Full Blog CRUD:** Create, read, update, and POST-only delete with confirmation.
- **Search & Pagination:** Prepared-statement `LIKE` search across title and content, 5 posts per page (`LIMIT`/`OFFSET`), query preservation, and edge-case page clamping.
- **Authentication & Sessions:** Registration with `password_hash()`, `password_verify()`, session ID regeneration on login, and CSRF-protected POST logout.
- **Editorial Responsive UI:** Clean teal/neutral design supporting 360px mobile screens through desktop displays.

## 3. Technologies Used

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend | PHP 8+ |
| Database | MySQL / MariaDB via PDO |
| Web Server | Apache (XAMPP) |
| Version Control | Git |

## 4. System Requirements

- **XAMPP** (with Apache, MySQL/MariaDB, and PHP 8.0 or newer)
- PHP extensions: `pdo_mysql`, `mbstring`, `curl` (for running automated tests)
- Modern web browser (Chrome, Edge, Firefox, or Safari)

## 5. Project Folder Structure

```text
blog-management-system/
├── index.php               # Homepage feed, search, and pagination
├── register.php            # Editor registration
├── login.php               # User authentication
├── logout.php              # CSRF-protected POST logout
├── post_create.php         # Create new blog post
├── post_edit.php           # Edit post (owner or admin)
├── post_delete.php         # POST-only delete post (owner or admin)
├── admin_users.php         # Admin-only user & role management
├── setup_admin.php         # One-time first-administrator setup
├── config/
│   └── db.php              # .env loader and PDO connection factory
├── includes/
│   ├── auth.php            # Session, CSRF, escaping, and RBAC helpers
│   ├── header.php          # Shared header and role-aware navigation
│   ├── footer.php          # Shared footer
│   └── post_form.php       # Reusable create/edit post form
├── assets/
│   ├── style.css           # Editorial responsive stylesheet
│   └── app.js              # Mobile nav, alerts, delete confirm, counters
├── database/
│   ├── blog.sql            # Database & table schema (InnoDB, utf8mb4)
│   └── sample_data.sql     # Sample editor accounts & 12 realistic posts
├── tests/
│   ├── README.md           # Test suite instructions
│   └── run_tests.php       # Automated 31-test-case integration runner
├── docs/
│   ├── architecture.md     # 3-tier, DFD L0/L1, Use Case & Request diagrams
│   ├── database-design.md  # ER diagram and schema details
│   └── security.md         # Auth sequence diagram and security controls
├── .env.example            # Sample environment configuration
├── .gitignore
├── README.md
└── FINAL_COMPLETION_REPORT.md
```

## 6. Database Architecture

- Database: `blog` (`InnoDB`, `utf8mb4_unicode_ci`)
- Tables: `users` (`id`, `username` UNIQUE, `password`, `role`, `created_at`) and `posts` (`id`, `title`, `content`, `user_id` FK `ON DELETE CASCADE`, `created_at`).
- Detailed ER diagram and indexing documentation: [docs/database-design.md](docs/database-design.md)
- System architecture & Mermaid diagrams: [docs/architecture.md](docs/architecture.md)

## 7. Installation Procedure

1. Install **XAMPP** for Windows (if not already installed).
2. Copy or clone the `blog-management-system` folder into `C:\xampp\htdocs\blog-management-system`.
3. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.

## 8. Database Initialization

1. Open `http://localhost/phpmyadmin` in your browser (or use the MySQL CLI).
2. Import `database/blog.sql` to create the `blog` database and tables.
3. Import `database/sample_data.sql` to populate 3 sample editor accounts and 12 sample blog posts.

## 9. Environment Configuration

1. Copy `.env.example` to `.env` inside `blog-management-system/`.
2. Update `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` to match your local MySQL credentials (XAMPP default is user `root` with an empty password).

## 10. How to Run the Application

1. Ensure Apache and MySQL are running in XAMPP Control Panel.
2. Open `http://localhost/blog-management-system/` in your browser.

## 11. How to Create the First Administrator

For security, no predictable default admin password is shipped in `sample_data.sql`.
1. Before any admin exists, visit `http://localhost/blog-management-system/setup_admin.php` (or run `php setup_admin.php <username> <password>` from CLI).
2. Enter your chosen administrator username and a strong password (minimum 8 characters).
3. Once the first admin is created, `setup_admin.php` locks itself automatically (HTTP `403`).

## 12. How to Use the Application

- **Visitors:** Browse `index.php`, use the search bar, and navigate pages.
- **Editors:** Register via `register.php`, log in, click **Create Post**, view **My Posts**, and edit or delete your own articles.
- **Administrators:** Log in, use **All Posts** to manage any article, and open **Manage Users** (`admin_users.php`) to update user roles.

## 13. Testing Procedure

Run the automated 31-test-case suite against your running XAMPP server:

```bash
cd C:\xampp\htdocs\blog-management-system
C:\xampp\php\php.exe tests\run_tests.php http://localhost/blog-management-system
```

See [tests/README.md](tests/README.md) for details.

## 14. Security Implementation

Full details and authentication sequence diagram are documented in [docs/security.md](docs/security.md). Key protections include PDO prepared statements (`ATTR_EMULATE_PREPARES = false`), `htmlspecialchars()` output escaping, `random_bytes(32)` + `hash_equals()` CSRF tokens, `password_hash()` / `password_verify()`, hardened `HttpOnly`/`SameSite=Lax` sessions, and server-side RBAC.

## 15. Known Limitations

- Blog content is intentionally plain text (no rich-text/Markdown rendering).
- No email-based password reset, comments, categories/tags, or image upload features (outside current scope).
- Live execution of PHP/MySQL tests requires a local XAMPP/PHP+MySQL environment.

---

## Demonstration Checklist (14 Steps)

1. **Open homepage without logging in** — Proves public guest read access works.
2. **Search for a blog post** (e.g., `"prepared"`) — Proves PDO `LIKE` search works across title/content.
3. **Navigate to page two** — Proves `LIMIT`/`OFFSET` pagination and query preservation.
4. **Register a new editor** — Proves validation, duplicate check, `password_hash()`, and default `editor` role.
5. **Log in as an editor** — Proves `password_verify()` and session regeneration.
6. **Create a blog post** — Proves authenticated creation and server-side validation.
7. **Edit the newly created post** — Proves owner authorization and update persistence.
8. **Delete the post** — Proves CSRF-protected POST deletion with confirmation.
9. **Log out** — Proves CSRF-protected POST logout and session destruction.
10. **Log in as administrator** — Proves admin authentication and admin navigation.
11. **Open user management** — Proves admin-only access to `admin_users.php`.
12. **Change a user's role** — Proves validated role updates and last-admin protection.
13. **Attempt unauthorized access as an editor** (e.g., open `admin_users.php` or another user's `post_edit.php`) — Proves server-side RBAC.
14. **Demonstrate that access is denied** — Proves HTTP `403` enforcement independent of UI buttons.
