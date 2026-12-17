<?php
/**
 * Database connection manager.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Provides ONE shared PDO connection for the whole request (Singleton pattern).
 *
 * Opening a database connection is slow, so instead of every class creating
 * its own, they all call Database::getConnection() and receive the same object.
 * The constructor is private so nobody can write `new Database()`.
 */
final class Database
{
    /** @var PDO|null The single shared connection (null until first use). */
    private static ?PDO $connection = null;

    /**
     * Private constructor: prevents creating instances with `new`.
     */
    private function __construct()
    {
    }

    /**
     * Return the shared PDO connection, creating it on first call.
     *
     * If the connection fails, the real error is written to the server log
     * and the visitor only sees a generic message, so credentials and
     * server details are never shown in the browser.
     *
     * @return PDO Connected PDO instance.
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );

            $options = [
                // Throw exceptions on SQL errors instead of failing silently.
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Return rows as ['column' => value] arrays.
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Use REAL prepared statements: SQL and data travel separately.
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $exception) {
                error_log('Database connection failed: ' . $exception->getMessage());
                http_response_code(500);
                exit('The library system is temporarily unavailable. Please try again later.');
            }
        }

        return self::$connection;
    }
}
