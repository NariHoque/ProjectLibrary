<?php
/**
 * User database queries.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Reads and saves users in the users table.
 */
final class User
{
    /**
     * @param PDO $db Database connection.
     */
    public function __construct(private PDO $db)
    {
    }

    /**
     * Finds a user by ID (without the password hash).
     *
     * @param int $userId User ID.
     * @return array<string, mixed>|null User row, or null.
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
     * Is this email already registered?
     *
     * @param string $email Email.
     * @return bool
     */
    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :email');
        $stmt->execute(['email' => self::normaliseEmail($email)]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Is this username already taken?
     *
     * @param string $username Username.
     * @return bool
     */
    public function usernameExists(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE username = :username');
        $stmt->execute(['username' => trim($username)]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Creates a user with a hashed password.
     *
     * @param string $username Username.
     * @param string $email    Email.
     * @param string $password Plain password (it gets hashed).
     * @param int    $roleId   Role ID.
     * @return int New user ID.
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
     * Checks an email and password for login.
     *
     * @param string $email    Email.
     * @param string $password Password.
     * @return array<string, mixed>|null User row without the hash, or null if wrong.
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

        // Upgrade old hashes if PHP's default algorithm changed.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->updatePasswordHash((int) $user['user_id'], $password);
        }

        unset($user['password_hash']);

        return $user;
    }

    /**
     * Saves a new password hash.
     *
     * @param int    $userId   User ID.
     * @param string $password Plain password.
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
     * Trims an email and makes it lowercase.
     *
     * @param string $email Email.
     * @return string
     */
    private static function normaliseEmail(string $email): string
    {
        return strtolower(trim($email));
    }
}
