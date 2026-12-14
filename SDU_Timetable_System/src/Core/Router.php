<?php

namespace App\Core;

/**
 * Front-controller router: maps the requested page name (e.g. "my-courses.php")
 * to its controller using the table in src/routes.php.
 */
final class Router
{
    /** @var string Page name of the current request, e.g. "my-courses.php". */
    private static $currentPage = '';

    /** @var array<string, string> */
    private $routes;

    public function __construct(array $routes)
    {
        $this->routes = $routes;
    }

    /**
     * Page name of the current request (used e.g. to highlight navigation).
     */
    public static function currentPage(): string
    {
        return self::$currentPage;
    }

    public function dispatch(string $requestUri): void
    {
        $page = basename((string)parse_url($requestUri, PHP_URL_PATH));

        if (!isset($this->routes[$page])) {
            // The folder URL itself and index.php lead to the login page.
            if ($page === 'index.php' || substr($page, -4) !== '.php') {
                redirect('login.php');
            }

            http_response_code(404);
            exit('Page not found.');
        }

        self::$currentPage = $page;
        $controller = $this->routes[$page];
        (new $controller())->handle();
    }
}
