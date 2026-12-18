<?php
/**
 * Startup file included by every page.
 * Loads the config and helpers, sets up class loading and starts the session.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/** Path of the prototype folder. */
define('APP_ROOT', dirname(__DIR__));

$configFile = APP_ROOT . '/includes/config.php';

if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration missing: copy includes/config.example.php to includes/config.php.');
}

require_once $configFile;
require_once APP_ROOT . '/includes/helpers.php';

// Loads classes/ClassName.php automatically when a class is first used.
spl_autoload_register(static function (string $className): void {
    $file = APP_ROOT . '/classes/' . $className . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

Auth::startSession();
