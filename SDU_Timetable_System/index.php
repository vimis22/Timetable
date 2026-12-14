<?php
/**
 * Single entry point (front controller).
 *
 * Every page URL such as /my-courses.php is rewritten to this file by
 * .htaccess (Apache) and dispatched to its controller via src/routes.php.
 *
 * Local development:  php -S localhost:8000 index.php
 */

// PHP built-in server: let it serve real files (assets) directly.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))
    && parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) !== '/index.php') {
    return false;
}

require_once __DIR__ . '/src/bootstrap.php';

(new App\Core\Router(require __DIR__ . '/src/routes.php'))->dispatch($_SERVER['REQUEST_URI'] ?? '/');
