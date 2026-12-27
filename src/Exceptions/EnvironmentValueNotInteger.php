<?php

declare(strict_types=1);

namespace TinyBlocks\EnvironmentVariable\Exceptions;

use InvalidArgumentException;

/**
 * Raised when the value of an environment variable is not an integer.
 */
final class EnvironmentValueNotInteger extends InvalidArgumentException
{
    public function __construct(string $variable)
    {
        $template = 'The value for environment variable <%s> is invalid for conversion to <integer>.';

        parent::__construct(message: sprintf($template, $variable));
    }
}
