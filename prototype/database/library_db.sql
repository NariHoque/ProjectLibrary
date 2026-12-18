-- CN5006 Municipal Library - database
-- Works with MySQL 8+ / MariaDB 10.4+ (XAMPP).
-- Import: phpMyAdmin -> Import -> choose this file -> Go

-- Create the database (utf8mb4 for Greek text)
CREATE DATABASE IF NOT EXISTS cn5006_library
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE cn5006_library;

-- Drop old tables so the file can be imported again (children first)
DROP VIEW  IF EXISTS v_book_availability;
DROP TABLE IF EXISTS loans;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

-- Roles (1 = Member, 2 = Librarian)
CREATE TABLE roles (
    role_id    TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_name  VARCHAR(20)      NOT NULL,

    CONSTRAINT pk_roles           PRIMARY KEY (role_id),
    CONSTRAINT uq_roles_role_name UNIQUE (role_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Users (passwords stored as hashes only)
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
        ON DELETE RESTRICT          -- can't delete a role in use
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Books: each row is one physical copy
CREATE TABLE books (
    book_id           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    copy_code         VARCHAR(20)       NOT NULL,   -- barcode
    isbn              VARCHAR(13)       NULL,       -- text, not a number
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

-- Reservations
-- active_flag + the unique key allow only one active reservation per copy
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

-- Loans (returned_at is NULL while the book is out)
-- active_flag + the unique key allow only one open loan per copy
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

-- View: is each copy available? (no active reservation or open loan)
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

-- Sample data

-- Roles
INSERT INTO roles (role_id, role_name) VALUES
    (1, 'Member'),
    (2, 'Librarian');

-- Demo accounts:
--   member@library.test    / Member2026!
--   librarian@library.test / Librarian2026!
INSERT INTO users (username, email, password_hash, role_id) VALUES
    ('demo_member',    'member@library.test',
     '$2y$10$6BgPo2/eGj2NPkdHQluU3OcfTm6wltjnkd/7j8/U8fQQus/c8NIBq', 1),
    ('demo_librarian', 'librarian@library.test',
     '$2y$10$6UfpaOlDb0XGUv09HAbBEenx8l8.V78Wn.YyQXCE.lTCdthYZLzgy', 2);

-- Sample books (BK-0001 and BK-0002 are two copies of the same book)
INSERT INTO books (copy_code, isbn, title, author, publisher, publication_year, category) VALUES
    ('BK-0001', '9780141439518', 'Pride and Prejudice',      'Jane Austen',          'Penguin Classics', 2003, 'Classic Fiction'),
    ('BK-0002', '9780141439518', 'Pride and Prejudice',      'Jane Austen',          'Penguin Classics', 2003, 'Classic Fiction'),
    ('BK-0003', '9780140449136', 'The Odyssey',              'Homer',                'Penguin Classics', 2003, 'Classic Fiction'),
    ('BK-0004', '9780262033848', 'Introduction to Algorithms','Thomas H. Cormen',    'MIT Press',        2009, 'Computer Science'),
    ('BK-0005', '9780132350884', 'Clean Code',               'Robert C. Martin',     'Prentice Hall',    2008, 'Computer Science'),
    ('BK-0006', '9789600328836', 'Ο Καπετάν Μιχάλης',        'Νίκος Καζαντζάκης',    'Καζαντζάκη',       1953, 'Greek Literature');
