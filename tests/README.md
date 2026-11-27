# Automated Test Suite – Blog Management System

This directory contains the automated integration test runner (`run_tests.php`) covering all **31 mandatory test cases (T01–T31)** against a live PHP + MySQL instance.

## Prerequisites

1. XAMPP (Apache + MySQL/MariaDB + PHP 8+) running.
2. Database `blog` initialized from `database/blog.sql` and `database/sample_data.sql`.
3. PHP `curl` and `pdo_mysql` extensions enabled (enabled by default in XAMPP).

## Running the Tests

From the `blog-management-system` root directory:

```bash
php tests/run_tests.php http://localhost/blog-management-system
```

The test runner:
- Creates temporary test accounts (`test_editor_a`, `test_editor_b`, and ensures an admin test user exists or uses a dedicated test admin).
- Uses isolated cookie jars per user role (Guest, Editor A, Editor B, Admin).
- Executes all 31 HTTP + PDO test cases against the running server.
- Cleans up test records created during the run.
- Prints a structured PASS/FAIL summary table with expected vs. actual results.
