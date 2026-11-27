# Database Design

## 1. Entity-Relationship (ER) Diagram

```mermaid
erDiagram
    USERS ||--o{ POSTS : "authors (1:N)"
    USERS {
        int_unsigned id PK "AUTO_INCREMENT"
        varchar_50 username UK "NOT NULL, UNIQUE"
        varchar_255 password "NOT NULL, bcrypt hash"
        enum role "('admin','editor'), DEFAULT 'editor'"
        timestamp created_at "DEFAULT CURRENT_TIMESTAMP"
    }
    POSTS {
        int_unsigned id PK "AUTO_INCREMENT"
        varchar_150 title "NOT NULL"
        text content "NOT NULL"
        int_unsigned user_id FK "REFERENCES users(id) ON DELETE CASCADE"
        timestamp created_at "DEFAULT CURRENT_TIMESTAMP"
    }
```

## 2. Schema Specifications

- **Database Name:** `blog`
- **Storage Engine:** `InnoDB` (ACID transactions and foreign key enforcement)
- **Character Set / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`

### `users` Table
- `id`: `INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
- `username`: `VARCHAR(50) NOT NULL` with `UNIQUE KEY uq_users_username`
- `password`: `VARCHAR(255) NOT NULL` storing `password_hash()` output
- `role`: `ENUM('admin', 'editor') NOT NULL DEFAULT 'editor'` with `KEY idx_users_role`
- `created_at`: `TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`

### `posts` Table
- `id`: `INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
- `title`: `VARCHAR(150) NOT NULL`
- `content`: `TEXT NOT NULL`
- `user_id`: `INT UNSIGNED NOT NULL` with `KEY idx_posts_user_id` and `CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE`
- `created_at`: `TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP` with `KEY idx_posts_created_at`

## 3. Initialization Files

- [database/blog.sql](../database/blog.sql) — Creates the `blog` database and both tables with constraints and indexes.
- [database/sample_data.sql](../database/sample_data.sql) — Seeds sample editor accounts and 12 realistic blog posts.
