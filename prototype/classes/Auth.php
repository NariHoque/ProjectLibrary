<?php
/**
 * Authentication, sessions and role-based access control (RBAC).
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Everything to do with "who is logged in and what may they open".
 *
 * All methods are static because there is only one session per request,
 * so there is nothing to create multiple objects of. Pages simply call:
 *     Auth::requireLogin();                 // any logged-in user
 *     Auth::requireRole(Role::LIBRARIAN);   // librarians only
 */
final class Auth
{
    /** Custom session cookie name (instead of PHP's default PHPSESSID). */
    private const SESSION_NAME = 'LIBRARY_SESSION';

    /**
     * Start the PHP session with secure cookie settings.
     * Called once per request by includes/init.php.
     *
     * @return void
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        // Reject session IDs the server did not create itself.
        ini_set('session.use_strict_mode', '1');

        session_name(self::SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,          // cookie deleted when the browser closes
            'path'     => '/',
            'secure'   => $isHttps,   // only sent over HTTPS when available
            'httponly' => true,       // JavaScript cannot read it (limits XSS damage)
            'samesite' => 'Lax',      // not sent on most cross-site requests (limits CSRF)
        ]);

        session_start();
    }

    /**
     * Try to log in with email and password.
     *
     * @param string $email    Email typed by the user.
     * @param string $password Password typed by the user.
     * @return bool True on success (session created), false if credentials are wrong.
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
     * Store the logged-in user in the session.
     *
     * session_regenerate_id(true) gives the user a brand-new session ID at
     * login, which defeats "session fixation" (an attacker planting a known
     * session ID before the victim logs in).
     *
     * @param array<string, mixed> $user Row with user_id, username and role_id.
     * @return void
     */
    public static function login(array $user): void
    {
        session_regenerate_id(true);

        $_SESSION['user_id']  = (int) $user['user_id'];
        $_SESSION['username'] = (string) $user['username'];
        $_SESSION['role_id']  = (int) $user['role_id'];
    }

    /**
     * Log out completely: empty the session data, delete the session
     * cookie in the browser, and destroy the session file on the server.
     *
     * @return void
     */
    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,   // a date in the past = delete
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
     * Is someone logged in?
     *
     * @return bool True if the session holds a user_id.
     */
    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * ID of the logged-in user.
     *
     * @return int|null User ID, or null for guests.
     */
    public static function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Username of the logged-in user.
     *
     * @return string|null Username, or null for guests.
     */
    public static function username(): ?string
    {
        return $_SESSION['username'] ?? null;
    }

    /**
     * Role ID of the logged-in user.
     *
     * @return int|null Role::MEMBER, Role::LIBRARIAN, or null for guests.
     */
    public static function roleId(): ?int
    {
        return $_SESSION['role_id'] ?? null;
    }

    /**
     * Does the logged-in user have one of the given roles?
     *
     * @param int ...$roleIds One or more allowed role IDs.
     * @return bool True if the user's role is in the list.
     */
    public static function hasRole(int ...$roleIds): bool
    {
        return self::check() && in_array(self::roleId(), $roleIds, true);
    }

    /**
     * Guard for pages that need ANY logged-in user.
     * Guests are sent to the login page.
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
     * Guard for role-specific pages (the RBAC check).
     * Guests go to login; logged-in users with the wrong role
     * get the "Forbidden Action" page.
     *
     * @param int ...$roleIds Role IDs allowed to open the page.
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
     * Stop the request with HTTP 403 and the "Forbidden Action" page.
     *
     * @return void Never returns.
     */
    public static function forbidden(): void
    {
        http_response_code(403);
        require APP_ROOT . '/includes/forbidden.php';
        exit;
    }
}
