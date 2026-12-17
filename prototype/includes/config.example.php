<?php
/**
 * Application configuration (TEMPLATE).
 *
 * Copy this file to `config.php` in the same folder and adjust the values.
 * `config.php` is listed in .gitignore, so real credentials never reach GitHub;
 * this example file is committed instead so others know which settings exist.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/* ---------- Database connection (XAMPP defaults) ---------- */

/** Database server address. 127.0.0.1 avoids the slow "localhost" lookup on Windows. */
const DB_HOST = '127.0.0.1';

/** MySQL/MariaDB port (XAMPP default). */
const DB_PORT = 3306;

/** Database name created by database/library_db.sql. */
const DB_NAME = 'cn5006_library';

/** Database user (XAMPP default is root). */
const DB_USER = 'root';

/** Database password (XAMPP default is empty). */
const DB_PASS = '';

/* ---------- Application settings ---------- */

/** Name shown in page titles and the navbar. */
const APP_NAME = 'Municipal Library';

/**
 * Special registration codes, keyed by role_id
 * (1 = Member, 2 = Librarian, matching the `roles` table).
 * Kept here, not in the database, because they are secrets/configuration.
 */
const REGISTRATION_CODES = [
    1 => 'MEMB2026',
    2 => 'LIBR2026',
];
