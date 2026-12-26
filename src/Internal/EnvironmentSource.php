<?php

declare(strict_types=1);

namespace TinyBlocks\EnvironmentVariable\Internal;

final class EnvironmentSource
{
    private const string REQUEST_METHOD = 'REQUEST_METHOD';
    private const string REQUEST_HEADER_PREFIX = 'HTTP_';

    private function __construct()
    {
    }

    public static function lookup(string $name): ?string
    {
        $isHeaderName = str_starts_with($name, self::REQUEST_HEADER_PREFIX);
        $isEnvTrusted = (!$isHeaderName || !isset($_ENV[self::REQUEST_METHOD]));
        $isProcessTrusted = (!$isHeaderName || getenv(self::REQUEST_METHOD, $isHeaderName) === false);

        $value = match (true) {
            $isEnvTrusted && is_scalar(($_ENV[$name] ?? null))     => (string)$_ENV[$name],
            !$isHeaderName && is_scalar(($_SERVER[$name] ?? null)) => (string)$_SERVER[$name],
            $isProcessTrusted                                      => getenv($name, $isHeaderName),
            default                                                => false
        };

        return $value === false ? null : $value;
    }
}
