# CN5006 – Municipal Library Web Application

Web & Mobile Applications Development (CN5006) coursework, University of East London.
A role-based library system built with **HTML5, Bulma CSS, Vanilla JavaScript, Leaflet.js, object-oriented PHP 8 and MySQL/MariaDB (PDO)**.

| Part | Scope | Status |
|------|-------|--------|
| A | Public home page with map, registration/login with roles, full database design, common dashboard with RBAC | Complete |
| B | Book catalogue, reservations and loans | Planned (placeholder pages in place) |

## Features (Part A)

- **Public home page:** library information, images, opening hours with a live "Open now" badge, and an interactive Leaflet.js map with a marker.
- **Registration:** username, email, password, role (Member / Librarian) and a special registration code. Validated in the browser (JavaScript) **and** on the server (PHP).
- **Login / logout:** passwords hashed with `password_hash()` and checked with `password_verify()`. The session stores `user_id`, `username` and `role_id`, and is fully destroyed on logout.
- **Common dashboard:** only for logged-in users; it shows a different menu for each role.
- **RBAC:** opening another role's page returns HTTP 403 with the message **"Forbidden Action"**.
- **Security:** PDO prepared statements, output escaping (XSS), CSRF tokens, session ID regeneration, secure cookie flags.

## Tech stack

- **Front end:** HTML5, [Bulma](https://bulma.io/) 1.0 (CDN), Vanilla JS, [Leaflet](https://leafletjs.com/) 1.9 (CDN)
- **Back end:** PHP 8+ (OOP, PDO prepared statements, sessions)
- **Database:** MySQL 8 / MariaDB 10.4+ (InnoDB, utf8mb4)
- **Version control:** Git + GitHub

## Folder structure

```
prototype/
├── index.php                 Public home page
├── register.php  login.php  logout.php
├── css/style.css             Theme and custom styles
├── js/main.js                Navbar menu, messages, "Open now" badge
├── js/map.js                 Leaflet map
├── js/validation.js          Client-side form validation
├── pictures/                 Illustrations and logo (SVG)
├── database/library_db.sql   Schema + seed data
├── classes/                  Auth, Database, Library, Navigation, Role, User, Validator
├── includes/                 init, config, helpers, header/footer, dashboard layout
└── dashboard/
    ├── index.php             Common dashboard (any logged-in user)
    ├── member/               Member-only pages (Part B placeholders)
    └── librarian/            Librarian-only pages (Part B placeholders)
```

## Running it locally (XAMPP)

1. Copy the project into `C:\xampp\htdocs\` (or `/Applications/XAMPP/htdocs/` on macOS).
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

### Testing role-based access

| Page | Guest | Member | Librarian |
|------|-------|--------|-----------|
| `dashboard/index.php` | → login | ✅ | ✅ |
| `dashboard/member/catalogue.php`, `reservations.php`, `loans.php` | → login | ✅ | ⛔ Forbidden Action |
| `dashboard/librarian/books.php`, `reservations.php`, `loans.php` | → login | ⛔ Forbidden Action | ✅ |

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

## Credits

- Map data © [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors; map library [Leaflet](https://leafletjs.com/) (BSD-2-Clause).
- CSS framework [Bulma](https://bulma.io/) (MIT).
- Illustrations in `prototype/pictures/` were created for this project.
