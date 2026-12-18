<?php
/**
 * Settings. Copy this file to config.php (config.php is not uploaded to GitHub).
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/* ---------- Database (XAMPP defaults) ---------- */

/** Database host. */
const DB_HOST = '127.0.0.1';

/** Database port. */
const DB_PORT = 3306;

/** Database name. */
const DB_NAME = 'cn5006_library';

/** Database user. */
const DB_USER = 'root';

/** Database password. */
const DB_PASS = '';

/* ---------- App settings ---------- */

/** Site name. */
const APP_NAME = 'Municipal Library';

/** Registration codes (1 = Member, 2 = Librarian). */
const REGISTRATION_CODES = [
    1 => 'MEMB2026',
    2 => 'LIBR2026',
];
