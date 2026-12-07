<?php

declare(strict_types=1);

namespace Fga\Laravel\Exceptions;

use Fga\Exception\FgaException;
use RuntimeException;

/**
 * The Laravel FGA configuration cannot be used.
 */
final class ConfigurationException extends RuntimeException implements FgaException
{
    public static function create(string $message): self
    {
        return new self($message);
    }
}
