<?php
/**
 * Helper functions used on every page.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Escapes text for HTML (stops XSS).
 *
 * @param string|int|float|null $value Value to print.
 * @return string
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Finds the web path of the prototype folder, e.g. "/ProjectLibrary/prototype".
 *
 * @return string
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

    // Not case-sensitive (Windows paths).
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $base = substr($appRoot, strlen($docRoot));
    } else {
        $base = '';
    }

    return $base;
}

/**
 * Makes a link to a page in the app.
 *
 * @param string $path Page path, e.g. "login.php".
 * @return string
 */
function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/**
 * Redirects to another page and stops the script.
 *
 * @param string $path Page path.
 * @return void
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Saves a message to show on the next page.
 *
 * @param string $type    "success", "danger", "warning" or "info".
 * @param string $message Message.
 * @return void
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Gets the saved message and removes it.
 *
 * @return array{type: string, message: string}|null
 */
function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Gets the CSRF token (creates it if needed).
 *
 * @return string
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Hidden input with the CSRF token, for forms.
 *
 * @return string
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Checks the CSRF token sent with a form.
 *
 * @return bool True if it matches.
 */
function verify_csrf(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';

    return is_string($submitted)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submitted);
}
