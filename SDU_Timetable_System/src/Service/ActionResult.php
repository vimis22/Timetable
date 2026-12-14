<?php

namespace App\Service;

/**
 * Outcome of a form action: a user-facing message and whether it succeeded.
 */
final class ActionResult
{
    /** @var string */
    public $message;

    /** @var string 'success' or 'error' (also used as CSS class) */
    public $type;

    /** @var array Extra flags for the controller/view. */
    public $extra;

    private function __construct(string $message, string $type, array $extra)
    {
        $this->message = $message;
        $this->type = $type;
        $this->extra = $extra;
    }

    public static function success(string $message, array $extra = []): self
    {
        return new self($message, 'success', $extra);
    }

    public static function error(string $message, array $extra = []): self
    {
        return new self($message, 'error', $extra);
    }

    public function isSuccess(): bool
    {
        return $this->type === 'success';
    }

    public function get(string $key, $default = null)
    {
        return $this->extra[$key] ?? $default;
    }
}
