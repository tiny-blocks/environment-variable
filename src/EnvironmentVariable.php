<?php

declare(strict_types=1);

namespace TinyBlocks\EnvironmentVariable;

use SensitiveParameter;
use TinyBlocks\EnvironmentVariable\Exceptions\ApplicationEnvironmentUnrecognized;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentVariableMissing;
use TinyBlocks\EnvironmentVariable\Internal\EnvironmentSource;
use TinyBlocks\EnvironmentVariable\Internal\EnvironmentValue;

/**
 * Environment variable read by its name, with the text of its value.
 */
final readonly class EnvironmentVariable implements Environment
{
    private function __construct(private EnvironmentValue $environmentValue)
    {
    }

    public static function from(string $name): EnvironmentVariable
    {
        $value = EnvironmentSource::lookup(name: $name);

        return is_null($value)
            ? throw new EnvironmentVariableMissing(variable: $name)
            : new EnvironmentVariable(environmentValue: EnvironmentValue::from(value: $value, variable: $name));
    }

    public static function fromOrDefault(
        string $name,
        #[SensitiveParameter] ?string $defaultValueIfNotFound = null
    ): EnvironmentVariable {
        $value = (EnvironmentSource::lookup(name: $name) ?? $defaultValueIfNotFound ?? '');

        return new EnvironmentVariable(environmentValue: EnvironmentValue::from(value: $value, variable: $name));
    }

    public function isTest(): bool
    {
        return $this->toApplicationEnvironment()->isTest();
    }

    /**
     * Returns the EnvironmentVariable as a list of texts.
     *
     * <p>The texts are separated by commas. The whitespace around each one is ignored, and an empty one is
     * dropped.</p>
     *
     * @return list<string> The texts, in the order of the value.
     */
    public function toList(): array
    {
        return $this->environmentValue->toList();
    }

    public function isLocal(): bool
    {
        return $this->toApplicationEnvironment()->isLocal();
    }

    public function toFloat(): float
    {
        return $this->environmentValue->toFloat();
    }

    public function hasValue(): bool
    {
        return $this->environmentValue->hasValue();
    }

    public function toString(): string
    {
        return $this->environmentValue->toString();
    }

    public function isStaging(): bool
    {
        return $this->toApplicationEnvironment()->isStaging();
    }

    public function toBoolean(): bool
    {
        return $this->environmentValue->toBoolean();
    }

    public function toInteger(): int
    {
        return $this->environmentValue->toInteger();
    }

    public function isProduction(): bool
    {
        return $this->toApplicationEnvironment()->isProduction();
    }

    public function isDevelopment(): bool
    {
        return $this->toApplicationEnvironment()->isDevelopment();
    }

    /**
     * Returns the EnvironmentVariable as an ApplicationEnvironment.
     *
     * <p>The value is matched against the aliases of each case, regardless of casing and of surrounding
     * whitespace.</p>
     *
     * @return ApplicationEnvironment The environment that recognizes the value.
     * @throws ApplicationEnvironmentUnrecognized If no application environment recognizes the value.
     */
    public function toApplicationEnvironment(): ApplicationEnvironment
    {
        return $this->environmentValue->toApplicationEnvironment();
    }
}
