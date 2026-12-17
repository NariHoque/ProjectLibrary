# CN5006 – Municipal Library Web Application

Web & Mobile Applications Development (CN5006) coursework, University of East London.
A role-based library system built with **HTML5, Bulma CSS, Vanilla JavaScript, Leaflet.js, object-oriented PHP 8 and MySQL/MariaDB (PDO)**.

| Part | Scope | Status |
|------|-------|--------|
| A | Public home page with map, registration/login with roles, full database design, common dashboard with RBAC | In progress |
| B | Book catalogue, reservations and loans | Planned |

## Tech stack

- **Front end:** HTML5, [Bulma](https://bulma.io/) (CDN), Vanilla JS, [Leaflet.js](https://leafletjs.com/) (CDN)
- **Back end:** PHP 8+ (OOP, PDO prepared statements, sessions)
- **Database:** MySQL 8 / MariaDB 10.4+ (InnoDB, utf8mb4)
- **Version control:** Git + GitHub

## Folder structure

```
prototype/
├── index.php          Public home page
├── css/               Custom stylesheets
├── js/                JavaScript (validation, map)
├── pictures/          Images
├── database/          library_db.sql (schema + seed data)
├── classes/           PHP classes (Database, User, Auth)
├── includes/          Shared config, header and footer
└── dashboard/         Logged-in area (role-based pages)
```

## Running it locally (XAMPP)

1. Copy or clone this repository into `C:\xampp\htdocs\` (or `/Applications/XAMPP/htdocs/` on macOS).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin, go to **Import**, choose `prototype/database/library_db.sql`, then click **Go**.
4. Copy `prototype/includes/config.example.php` to `config.php` and set your database credentials.
5. Visit http://localhost/ProjectLibrary/prototype/

### Demo accounts

| Role | Email | Password |
|------|-------|----------|
| Member | member@library.test | Member2026! |
| Librarian | librarian@library.test | Librarian2026! |

Registration codes: `MEMB2026` (Member), `LIBR2026` (Librarian).

## Database design (ER diagram)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "assigned to"
    USERS ||--o{ RESERVATIONS : makes
    USERS ||--o{ LOANS : borrows
    BOOKS ||--o{ RESERVATIONS : "reserved in"
    BOOKS ||--o{ LOANS : "lent in"

    ROLES {
        tinyint role_id PK
        varchar role_name UK
    }
    USERS {
        int user_id PK
        varchar username UK
        varchar email UK
        varchar password_hash
        tinyint role_id FK
        datetime created_at
    }
    BOOKS {
        int book_id PK
        varchar copy_code UK
        varchar isbn
        varchar title
        varchar author
        varchar publisher
        smallint publication_year
        varchar category
        datetime added_at
    }
    RESERVATIONS {
        int reservation_id PK
        int user_id FK
        int book_id FK
        datetime reserved_at
        datetime expires_at
        enum status
    }
    LOANS {
        int loan_id PK
        int user_id FK
        int book_id FK
        datetime loaned_at
        date due_date
        datetime returned_at
    }
```

Each `books` row is **one physical copy**. A copy is unavailable while it has an active reservation or an open loan, as reported by the `v_book_availability` view. The database also blocks a second active reservation, or a second open loan, of the same copy.
