<?php

namespace App\Core;

/**
 * Renders PHP templates from the views/ directory.
 *
 * Templates only display data handed to them by a controller; they never
 * query the database or read the request themselves.
 */
final class View
{
    /**
     * Render views/{$template}.php with $data extracted into local variables.
     */
    public static function render(string $template, array $data = []): void
    {
        $file = APP_ROOT . '/views/' . $template . '.php';

        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        (static function (string $__file, array $__data): void {
            extract($__data, EXTR_SKIP);
            require $__file;
        })($file, $data);
    }

    /**
     * Render a partial from inside another template.
     */
    public static function partial(string $template, array $data = []): void
    {
        self::render($template, $data);
    }
}
