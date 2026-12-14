<?php
/**
 * Application bootstrap.
 *
 * Every public entry point (the *.php files in the project root) requires this
 * file first. It registers the class autoloader for the App\ namespace and loads
 * the global view helpers.
 */

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

require_once __DIR__ . '/Support/helpers.php';
