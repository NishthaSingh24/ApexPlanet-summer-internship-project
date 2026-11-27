# System Architecture

## 1. Three-Tier Architecture

The Blog Management System follows a clean three-tier web architecture using native PHP 8+, Apache, and MySQL/MariaDB.

```mermaid
flowchart TB
    subgraph Presentation["Presentation Tier (Client Browser)"]
        UI["HTML5 Semantic Templates + CSS3 Editorial UI + Vanilla JS"]
    end

    subgraph Application["Application Tier (Apache + PHP 8+)"]
        Controllers["Page Controllers (index.php, login.php, register.php, post_*.php, admin_users.php)"]
        Middleware["Security & Auth Helpers (includes/auth.php: Session, CSRF, RBAC, Escaping)"]
        DataAccess["PDO Data Access Layer (config/db.php)"]
    end

    subgraph Data["Data Tier (MySQL / MariaDB)"]
        DB[("blog Database (users, posts)")]
    end

    UI <-->|"HTTP/HTTPS Requests & HTML Responses"| Controllers
    Controllers --> Middleware
    Controllers --> DataAccess
    DataAccess <-->|"PDO Prepared Statements (TCP/3306)"| DB
```

## 2. Level 0 Data Flow Diagram (Context Diagram)

```mermaid
flowchart LR
    Guest["Guest / Visitor"]
    Editor["Editor"]
    Admin["Administrator"]
    BMS(("Blog Management System"))

    Guest -->|"Search query, Page number, Registration/Login data"| BMS
    BMS -->|"Published posts, Search results, Auth forms"| Guest

    Editor -->|"Credentials, Post create/edit/delete, Logout"| BMS
    BMS -->|"My Posts view, Status notifications, Auth session"| Editor

    Admin -->|"Credentials, Any post CRUD, User role updates"| BMS
    BMS -->|"All Posts, User Management table, Notifications"| Admin
```

## 3. Level 1 Data Flow Diagram

```mermaid
flowchart TD
    User["User (Guest / Editor / Admin)"]
    P1(("1.0 Authentication & Session"))
    P2(("2.0 Post Feed, Search & Pagination"))
    P3(("3.0 Post CRUD & Ownership Check"))
    P4(("4.0 Admin User Role Management"))
    D1[("D1: users table")]
    D2[("D2: posts table")]

    User -->|"Register / Login / Logout"| P1
    P1 <-->|"Verify / Insert user"| D1

    User -->|"Search keyword, page number"| P2
    D2 -->|"Paginated posts"| P2
    D1 -->|"Author usernames"| P2
    P2 -->|"Rendered HTML cards"| User

    User -->|"Create / Edit / Delete post + CSRF"| P3
    P3 <-->|"Verify ownership & update"| D2

    User -->|"View users / Change role + CSRF"| P4
    P4 <-->|"Verify admin & update role"| D1
```

## 4. Use Case Diagram

```mermaid
flowchart LR
    Guest["Guest"]
    Editor["Editor"]
    Admin["Administrator"]

    UC1(["View & Search Posts"])
    UC2(["Paginate Feed"])
    UC3(["Register & Login"])
    UC4(["Create Post"])
    UC5(["Edit / Delete Own Post"])
    UC6(["Edit / Delete Any Post"])
    UC7(["Manage User Roles"])

    Guest --> UC1
    Guest --> UC2
    Guest --> UC3

    Editor --> UC1
    Editor --> UC2
    Editor --> UC4
    Editor --> UC5

    Admin --> UC1
    Admin --> UC2
    Admin --> UC4
    Admin --> UC6
    Admin --> UC7
```

## 5. Request-Processing Workflow

```mermaid
flowchart TD
    Req["Incoming HTTP Request"] --> Session["start_secure_session()"]
    Session --> Method{"POST Request?"}
    Method -- Yes --> CSRF["verify_csrf() via hash_equals()"]
    CSRF -- Invalid --> E403CSRF["HTTP 403 Error Page"]
    CSRF -- Valid --> AuthCheck
    Method -- No --> AuthCheck{"Protected Route?"}
    AuthCheck -- Guest on Protected --> LoginRedir["302 Redirect to login.php"]
    AuthCheck -- Role/Owner Check Fails --> E403["HTTP 403 Access Denied"]
    AuthCheck -- Authorized --> Validate["Server-Side Input Validation"]
    Validate -- Errors --> RenderForm["Re-render Form with Escaped Errors"]
    Validate -- Valid --> DB["Execute PDO Prepared Statement"]
    DB --> Redirect["302 PRG Redirect with Flash Message"]
```
