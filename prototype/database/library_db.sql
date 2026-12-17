-- =====================================================================
--  CN5006 Municipal Library Web Application - Database Schema
--  File:      prototype/database/library_db.sql
--  Target:    MySQL 8.0+ / MariaDB 10.4+ (XAMPP compatible)
--  Covers:    Part A (users, roles, login) AND Part B (catalogue,
--             reservations, loans) so the schema never has to be redesigned.
--
--  How to import:
--    phpMyAdmin -> Import -> choose this file -> Go
--    or CLI:     mysql -u root -p < library_db.sql
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Create and select the database
--    utf8mb4 = full Unicode (Greek titles, emoji, etc.).
--    utf8mb4_unicode_ci works on BOTH MySQL and MariaDB
--    (utf8mb4_0900_ai_ci is MySQL-only and breaks MariaDB imports).
-- ---------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS cn5006_library
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE cn5006_library;

-- ---------------------------------------------------------------------
-- 2. Drop old objects so the file can be re-imported cleanly.
--    Children are dropped BEFORE parents, otherwise the foreign keys
--    would block the DROP.
-- ---------------------------------------------------------------------
DROP VIEW  IF EXISTS v_book_availability;
DROP TABLE IF EXISTS loans;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

-- =====================================================================
-- TABLE: roles
-- Lookup table for the two user roles (Member, Librarian).
-- IDs are fixed (1, 2) because the PHP code checks role_id values.
-- =====================================================================
CREATE TABLE roles (
    role_id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_name  VARCHAR(20)      NOT NULL,

    CONSTRAINT pk_roles           PRIMARY KEY (role_id),
    CONSTRAINT uq_roles_role_name UNIQUE (role_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TABLE: users
-- One row per registered account. Passwords are stored ONLY as
-- password_hash() output (bcrypt today = 60 chars; VARCHAR(255) leaves
-- room for stronger future algorithms, as the PHP manual recommends).
-- =====================================================================
CREATE TABLE users (
    user_id        INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    username       VARCHAR(50)      NOT NULL,
    email          VARCHAR(255)     NOT NULL,
    password_hash  VARCHAR(255)     NOT NULL,
    role_id        TINYINT UNSIGNED NOT NULL,
    created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_users          PRIMARY KEY (user_id),
    CONSTRAINT uq_users_username UNIQUE (username),
    CONSTRAINT uq_users_email    UNIQUE (email),
    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles (role_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT          -- cannot delete a role still in use
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TABLE: books
-- IMPORTANT: each row is ONE PHYSICAL COPY (per the brief).
-- Two copies of the same title = two rows with the same ISBN but
-- different book_id and different copy_code (shelf barcode).
-- Availability is NOT stored here; it is derived from active
-- reservations/loans (see v_book_availability) so it can never get
-- out of sync.
-- =====================================================================
CREATE TABLE books (
    book_id           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    copy_code         VARCHAR(20)       NOT NULL,   -- barcode on the physical copy
    isbn              VARCHAR(13)       NULL,       -- 10 or 13 chars, kept as text (leading zeros, 'X')
    title             VARCHAR(255)      NOT NULL,
    author            VARCHAR(255)      NOT NULL,
    publisher         VARCHAR(150)      NULL,
    publication_year  SMALLINT UNSIGNED NULL,
    category          VARCHAR(100)      NULL,
    added_at          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_books            PRIMARY KEY (book_id),
    CONSTRAINT uq_books_copy_code  UNIQUE (copy_code),
    CONSTRAINT chk_books_year      CHECK (publication_year IS NULL
                                          OR publication_year BETWEEN 1000 AND 2100),
    INDEX idx_books_title  (title),
    INDEX idx_books_author (author),
    INDEX idx_books_isbn   (isbn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TABLE: reservations
-- A member reserves a specific copy. History is kept: rows are never
-- deleted, only their status changes.
--
-- active_flag is a generated column: 1 when status = 'active',
-- otherwise NULL. A UNIQUE index on (book_id, active_flag) therefore
-- allows MANY past reservations of a copy but only ONE active one,
-- because UNIQUE indexes ignore NULLs. This enforces the brief's rule
-- at database level, not just in PHP.
-- =====================================================================
CREATE TABLE reservations (
    reservation_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    book_id         INT UNSIGNED NOT NULL,
    reserved_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at      DATETIME     NULL,
    status          ENUM('active', 'fulfilled', 'cancelled', 'expired')
                                 NOT NULL DEFAULT 'active',
    active_flag     TINYINT GENERATED ALWAYS AS
                        (IF(status = 'active', 1, NULL)) STORED,

    CONSTRAINT pk_reservations PRIMARY KEY (reservation_id),
    CONSTRAINT uq_reservations_one_active_per_book UNIQUE (book_id, active_flag),
    CONSTRAINT fk_reservations_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reservations_book
        FOREIGN KEY (book_id) REFERENCES books (book_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_reservations_dates
        CHECK (expires_at IS NULL OR expires_at > reserved_at),
    INDEX idx_reservations_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TABLE: loans
-- A copy physically lent to a member. A loan is "active" while
-- returned_at IS NULL. Same generated-column trick: only ONE open
-- loan per copy at any time.
-- =====================================================================
CREATE TABLE loans (
    loan_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    book_id      INT UNSIGNED NOT NULL,
    loaned_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    due_date     DATE         NOT NULL,
    returned_at  DATETIME     NULL,
    active_flag  TINYINT GENERATED ALWAYS AS
                     (IF(returned_at IS NULL, 1, NULL)) STORED,

    CONSTRAINT pk_loans PRIMARY KEY (loan_id),
    CONSTRAINT uq_loans_one_active_per_book UNIQUE (book_id, active_flag),
    CONSTRAINT fk_loans_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_loans_book
        FOREIGN KEY (book_id) REFERENCES books (book_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_loans_due      CHECK (due_date >= DATE(loaned_at)),
    CONSTRAINT chk_loans_returned CHECK (returned_at IS NULL OR returned_at >= loaned_at),
    INDEX idx_loans_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- VIEW: v_book_availability
-- Every copy plus a computed is_available flag (1 = can be reserved).
-- A copy is unavailable if it has an active reservation OR an open loan.
-- Part B can simply run: SELECT * FROM v_book_availability WHERE is_available = 1;
-- =====================================================================
CREATE VIEW v_book_availability AS
SELECT
    b.book_id,
    b.copy_code,
    b.isbn,
    b.title,
    b.author,
    b.category,
    CASE
        WHEN EXISTS (SELECT 1 FROM reservations r
                     WHERE r.book_id = b.book_id AND r.status = 'active')
          OR EXISTS (SELECT 1 FROM loans l
                     WHERE l.book_id = b.book_id AND l.returned_at IS NULL)
        THEN 0 ELSE 1
    END AS is_available
FROM books b;

-- =====================================================================
-- SEED DATA
-- =====================================================================

-- Roles: fixed IDs that the PHP code relies on (1 = Member, 2 = Librarian)
INSERT INTO roles (role_id, role_name) VALUES
    (1, 'Member'),
    (2, 'Librarian');

-- Demo accounts so the examiner can test RBAC immediately.
--   member@library.test    / Member2026!
--   librarian@library.test / Librarian2026!
-- Hashes generated with PHP password_hash(..., PASSWORD_DEFAULT) (bcrypt).
INSERT INTO users (username, email, password_hash, role_id) VALUES
    ('demo_member',    'member@library.test',
     '$2y$10$6BgPo2/eGj2NPkdHQluU3OcfTm6wltjnkd/7j8/U8fQQus/c8NIBq', 1),
    ('demo_librarian', 'librarian@library.test',
     '$2y$10$6UfpaOlDb0XGUv09HAbBEenx8l8.V78Wn.YyQXCE.lTCdthYZLzgy', 2);

-- Sample catalogue. Note rows 1 and 2: same ISBN/title, two physical copies.
INSERT INTO books (copy_code, isbn, title, author, publisher, publication_year, category) VALUES
    ('BK-0001', '9780141439518', 'Pride and Prejudice',      'Jane Austen',          'Penguin Classics', 2003, 'Classic Fiction'),
    ('BK-0002', '9780141439518', 'Pride and Prejudice',      'Jane Austen',          'Penguin Classics', 2003, 'Classic Fiction'),
    ('BK-0003', '9780140449136', 'The Odyssey',              'Homer',                'Penguin Classics', 2003, 'Classic Fiction'),
    ('BK-0004', '9780262033848', 'Introduction to Algorithms','Thomas H. Cormen',    'MIT Press',        2009, 'Computer Science'),
    ('BK-0005', '9780132350884', 'Clean Code',               'Robert C. Martin',     'Prentice Hall',    2008, 'Computer Science'),
    ('BK-0006', '9789600328836', 'Ο Καπετάν Μιχάλης',        'Νίκος Καζαντζάκης',    'Καζαντζάκη',       1953, 'Greek Literature');
