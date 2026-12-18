<?php
/**
 * Database connection.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Gives one shared PDO connection (singleton).
 */
final class Database
{
    /** @var PDO|null The shared connection. */
    private static ?PDO $connection = null;

    /**
     * Private so the class can't be created with new.
     */
    private function __construct()
    {
    }

    /**
     * Returns the connection, creating it the first time.
     *
     * @return PDO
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
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw errors
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows as arrays
                PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
            ];

            try {
                self::$connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $exception) {
                // Log the real error, show a simple message.
                error_log('Database connection failed: ' . $exception->getMessage());
                http_response_code(500);
                exit('The library system is temporarily unavailable. Please try again later.');
            }
        }

        return self::$connection;
    }
}
