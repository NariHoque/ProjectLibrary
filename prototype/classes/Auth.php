<?php
/**
 * Login, logout, sessions and role checks.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Handles the logged-in user and page access.
 */
final class Auth
{
    /** Name of the session cookie. */
    private const SESSION_NAME = 'LIBRARY_SESSION';

    /**
     * Starts the session with safe cookie settings.
     *
     * @return void
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        // Only accept session IDs made by the server.
        ini_set('session.use_strict_mode', '1');

        session_name(self::SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,          // until the browser closes
            'path'     => '/',
            'secure'   => $isHttps,   // HTTPS only when available
            'httponly' => true,       // JavaScript can't read it
            'samesite' => 'Lax',      // not sent from other sites
        ]);

        session_start();
    }

    /**
     * Checks the login details and logs the user in.
     *
     * @param string $email    Email.
     * @param string $password Password.
     * @return bool True if the login worked.
     */
    public static function attempt(string $email, string $password): bool
    {
        $users = new User(Database::getConnection());
        $user  = $users->verifyCredentials($email, $password);

        if ($user === null) {
            return false;
        }

        self::login($user);

        return true;
    }

    /**
     * Saves the user in the session.
     *
     * @param array<string, mixed> $user User row.
     * @return void
     */
    public static function login(array $user): void
    {
        // New session ID at login (stops session fixation).
        session_regenerate_id(true);

        $_SESSION['user_id']  = (int) $user['user_id'];
        $_SESSION['username'] = (string) $user['username'];
        $_SESSION['role_id']  = (int) $user['role_id'];
    }

    /**
     * Logs out: clears the session, deletes the cookie and destroys the session.
     *
     * @return void
     */
    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,   // past date = delete
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }

        session_destroy();
    }

    /**
     * Is a user logged in?
     *
     * @return bool
     */
    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * Logged-in user's ID.
     *
     * @return int|null Null for guests.
     */
    public static function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Logged-in user's username.
     *
     * @return string|null Null for guests.
     */
    public static function username(): ?string
    {
        return $_SESSION['username'] ?? null;
    }

    /**
     * Logged-in user's role ID.
     *
     * @return int|null Null for guests.
     */
    public static function roleId(): ?int
    {
        return $_SESSION['role_id'] ?? null;
    }

    /**
     * Does the user have one of these roles?
     *
     * @param int ...$roleIds Allowed roles.
     * @return bool
     */
    public static function hasRole(int ...$roleIds): bool
    {
        return self::check() && in_array(self::roleId(), $roleIds, true);
    }

    /**
     * Sends guests to the login page.
     *
     * @return void
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            set_flash('warning', 'Please log in to continue.');
            redirect('login.php');
        }
    }

    /**
     * Only lets the given roles open the page.
     *
     * @param int ...$roleIds Allowed roles.
     * @return void
     */
    public static function requireRole(int ...$roleIds): void
    {
        self::requireLogin();

        if (!self::hasRole(...$roleIds)) {
            self::forbidden();
        }
    }

    /**
     * Shows the "Forbidden Action" page (HTTP 403) and stops.
     *
     * @return void
     */
    public static function forbidden(): void
    {
        http_response_code(403);
        require APP_ROOT . '/includes/forbidden.php';
        exit;
    }
}
