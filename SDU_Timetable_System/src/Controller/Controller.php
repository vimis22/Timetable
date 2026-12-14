<?php

namespace App\Controller;

use App\Core\Database;
use App\Core\View;
use PDO;

/**
 * Base class for page controllers.
 *
 * A controller reads the request, delegates work to services/repositories and
 * hands the resulting data to a view template.
 */
abstract class Controller
{
    abstract public function handle(): void;

    protected function db(): PDO
    {
        return Database::connection();
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function render(string $view, array $data = []): void
    {
        View::render($view, $data);
    }

    /**
     * Return $requested when it is one of $options, otherwise the first option
     * (or '' when there are no options). Used for semester dropdowns.
     */
    protected function chooseOption(array $options, $requested): string
    {
        if (in_array($requested, $options, true)) {
            return $requested;
        }

        return $options[0] ?? '';
    }
}
