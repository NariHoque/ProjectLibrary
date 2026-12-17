<?php
/**
 * Small reusable helper functions used across all pages.
 *
 * These are plain functions (not a class) because they are stateless
 * one-liners that every view needs, e.g. e($text) inside HTML.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Escape a value for safe output inside HTML (prevents XSS).
 *
 * Always use this when printing anything that came from a user or the database:
 *     <?= e($username) ?>
 *
 * @param string|int|float|null $value The value to escape.
 * @return string HTML-safe text.
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Work out the web path of the prototype/ folder automatically,
 * e.g. "/ProjectLibrary/prototype". This means links keep working
 * whatever folder name the examiner unzips the project into.
 *
 * @return string Base URL path without a trailing slash ("" if at web root).
 */
function base_url(): string
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $appRoot = realpath(APP_ROOT) ?: APP_ROOT;

    $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
    $appRoot = rtrim(str_replace('\\', '/', $appRoot), '/');

    // Case-insensitive check because Windows paths ignore letter case.
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $base = substr($appRoot, strlen($docRoot));
    } else {
        $base = '';
    }

    return $base;
}

/**
 * Build a full URL path to a page inside the application.
 *
 * @param string $path Path relative to prototype/, e.g. "login.php" or "dashboard/index.php".
 * @return string Absolute URL path, e.g. "/ProjectLibrary/prototype/login.php".
 */
function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/**
 * Send the browser to another page and stop the script.
 *
 * `exit` is essential: without it PHP keeps running the rest of the
 * page (e.g. protected content) after sending the redirect header.
 *
 * @param string $path Path relative to prototype/, e.g. "login.php".
 * @return void Never returns.
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Store a one-time message to show on the next page (a "flash" message).
 *
 * @param string $type    Bulma colour: "success", "danger", "warning" or "info".
 * @param string $message Text to display.
 * @return void
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Read the flash message (if any) and delete it so it only shows once.
 *
 * @return array{type: string, message: string}|null The message, or null if none.
 */
function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Get (or create) this session's CSRF token.
 *
 * The token is a random secret stored in the session and placed in every
 * form. A malicious site cannot read it, so it cannot forge a valid
 * form submission on the user's behalf (Cross-Site Request Forgery).
 *
 * @return string 64-character hexadecimal token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Hidden form field containing the CSRF token. Echo it inside every <form>.
 *
 * @return string HTML <input> element.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Check that a submitted form carried the correct CSRF token.
 *
 * hash_equals() compares in constant time, so attackers cannot guess the
 * token character by character from response timings.
 *
 * @return bool True if the token matches.
 */
function verify_csrf(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';

    return is_string($submitted)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submitted);
}
