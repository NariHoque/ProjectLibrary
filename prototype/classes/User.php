<?php
/**
 * User data access.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Reads and writes rows of the `users` table.
 *
 * All SQL for users lives here (and nowhere else), always as prepared
 * statements. Pages never write SQL themselves: they call these methods.
 */
final class User
{
    /**
     * @param PDO $db Database connection (usually Database::getConnection()).
     *                Passing it in ("dependency injection") keeps the class
     *                independent of where the connection comes from.
     */
    public function __construct(private PDO $db)
    {
    }

    /**
     * Find a user by ID. The password hash is deliberately NOT selected.
     *
     * @param int $userId User ID.
     * @return array<string, mixed>|null User row, or null if not found.
     */
    public function findById(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, role_id, created_at
               FROM users
              WHERE user_id = :id'
        );
        $stmt->execute(['id' => $userId]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Check whether an email address is already registered.
     *
     * @param string $email Email to look up.
     * @return bool True if taken.
     */
    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :email');
        $stmt->execute(['email' => self::normaliseEmail($email)]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Check whether a username is already taken.
     *
     * @param string $username Username to look up.
     * @return bool True if taken.
     */
    public function usernameExists(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE username = :username');
        $stmt->execute(['username' => trim($username)]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Create a new user account. The password is hashed here, so plain
     * text passwords never reach the database.
     *
     * Validation (format, codes, duplicates) is done BEFORE calling this.
     *
     * @param string $username Unique username.
     * @param string $email    Unique email address.
     * @param string $password Plain-text password typed by the user.
     * @param int    $roleId   Role::MEMBER or Role::LIBRARIAN.
     * @return int The new user's ID.
     */
    public function create(string $username, string $email, string $password, int $roleId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password_hash, role_id)
             VALUES (:username, :email, :password_hash, :role_id)'
        );
        $stmt->execute([
            'username'      => trim($username),
            'email'         => self::normaliseEmail($email),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role_id'       => $roleId,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Check an email/password pair (used by login).
     *
     * password_verify() re-hashes the typed password with the salt stored
     * inside the hash and compares the results. If PHP's default algorithm
     * has become stronger since the hash was made, the hash is upgraded.
     *
     * @param string $email    Email typed at login.
     * @param string $password Password typed at login.
     * @return array<string, mixed>|null User row WITHOUT the hash, or null if wrong.
     */
    public function verifyCredentials(string $email, string $password): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, role_id, password_hash
               FROM users
              WHERE email = :email'
        );
        $stmt->execute(['email' => self::normaliseEmail($email)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->updatePasswordHash((int) $user['user_id'], $password);
        }

        unset($user['password_hash']);

        return $user;
    }

    /**
     * Replace a user's stored hash with a fresh one.
     *
     * @param int    $userId   User ID.
     * @param string $password Plain-text password.
     * @return void
     */
    private function updatePasswordHash(int $userId, string $password): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET password_hash = :hash WHERE user_id = :id'
        );
        $stmt->execute([
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'id'   => $userId,
        ]);
    }

    /**
     * Store and compare emails in one consistent form (trimmed, lowercase).
     *
     * @param string $email Raw email.
     * @return string Normalised email.
     */
    private static function normaliseEmail(string $email): string
    {
        return strtolower(trim($email));
    }
}
