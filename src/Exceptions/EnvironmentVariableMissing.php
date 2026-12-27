<?php

declare(strict_types=1);

namespace TinyBlocks\EnvironmentVariable\Exceptions;

use InvalidArgumentException;

/**
 * Raised when an environment variable does not exist.
 */
final class EnvironmentVariableMissing extends InvalidArgumentException
{
    public function __construct(string $variable)
    {
        $template = 'Environment variable <%s> is missing.';

        parent::__construct(message: sprintf($template, $variable));
    }
}
