<?php
/**
 * Application bootstrap.
 *
 * Every page starts with ONE line:
 *     require_once __DIR__ . '/includes/init.php';            (pages in prototype/)
 *     require_once __DIR__ . '/../includes/init.php';         (pages in prototype/dashboard/)
 *
 * It loads the configuration and helper functions, registers the class
 * autoloader and starts the session, so no page has to repeat this setup.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/** Absolute filesystem path of the prototype/ folder. */
define('APP_ROOT', dirname(__DIR__));

$configFile = APP_ROOT . '/includes/config.php';

if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration missing: copy includes/config.example.php to includes/config.php.');
}

require_once $configFile;
require_once APP_ROOT . '/includes/helpers.php';

/*
 * Class autoloader: the first time PHP meets a class name it does not know
 * (e.g. `new User(...)`), it calls this function, which loads
 * classes/User.php. One class per file, file name = class name.
 */
spl_autoload_register(static function (string $className): void {
    $file = APP_ROOT . '/classes/' . $className . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

Auth::startSession();
