<?php

declare(strict_types=1);

namespace TinyBlocks\EnvironmentVariable;

use TinyBlocks\EnvironmentVariable\Exceptions\ApplicationEnvironmentUnrecognized;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentValueNotBoolean;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentValueNotFloat;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentValueNotInteger;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentVariableMissing;

/**
 * Environment variable, read by its name and converted to native types.
 *
 * <p>Values are resolved from <code>$_ENV</code>, then <code>$_SERVER</code>, then the process
 * environment.</p>
 *
 * <p>Web servers deliver request headers under names that start with <code>HTTP_</code>. Those names
 * are never read from <code>$_SERVER</code>, nor from a source that the request filled, which is one
 * that holds <code>REQUEST_METHOD</code>. PHP-FPM and CGI fill <code>$_ENV</code> that way when
 * <code>variables_order</code> contains <code>E</code>, and plain CGI fills the process environment.</p>
 */
interface Environment
{
    /**
     * Creates an Environment from the name of a variable.
     *
     * @param string $name The name of the environment variable.
     * @return Environment The environment variable instance.
     * @throws EnvironmentVariableMissing If the variable does not exist.
     */
    public static function from(string $name): Environment;

    /**
     * Creates an Environment from the name of a variable, or from a default when the variable does not exist.
     *
     * @param string $name The name of the environment variable.
     * @param string|null $defaultValueIfNotFound The value used when the variable does not exist, an empty text when it
     *                                            is not given.
     * @return Environment The environment variable instance, either with the found value or the default.
     */
    public static function fromOrDefault(string $name, ?string $defaultValueIfNotFound = null): Environment;

    /**
     * Tells whether the variable names the test environment.
     *
     * <p>The value is matched against the aliases of {@see ApplicationEnvironment::TEST}, regardless of
     * casing and of surrounding whitespace.</p>
     *
     * @return bool True if the value is an alias of the test environment, false if it names another one.
     * @throws ApplicationEnvironmentUnrecognized If no application environment recognizes the value.
     */
    public function isTest(): bool;

    /**
     * Tells whether the variable names the local environment.
     *
     * <p>The value is matched against the aliases of {@see ApplicationEnvironment::LOCAL}, regardless of
     * casing and of surrounding whitespace.</p>
     *
     * @return bool True if the value is an alias of the local environment, false if it names another one.
     * @throws ApplicationEnvironmentUnrecognized If no application environment recognizes the value.
     */
    public function isLocal(): bool;

    /**
     * Returns the Environment as a float.
     *
     * @return float The environment variable value as a float.
     * @throws EnvironmentValueNotFloat If the value cannot be converted to a float.
     */
    public function toFloat(): float;

    /**
     * Tells whether the variable has a value.
     *
     * <p>An empty text, only whitespace, and <code>null</code> in any letter case count as no value. Texts such as
     * <code>false</code>, <code>0</code>, and <code>-1</code> count as values.</p>
     *
     * @return bool True if the variable has a value, false otherwise.
     */
    public function hasValue(): bool;

    /**
     * Returns the Environment as a string.
     *
     * @return string The environment variable value as a string.
     */
    public function toString(): string;

    /**
     * Tells whether the variable names the staging environment.
     *
     * <p>The value is matched against the aliases of {@see ApplicationEnvironment::STAGING}, regardless of
     * casing and of surrounding whitespace.</p>
     *
     * @return bool True if the value is an alias of the staging environment, false if it names another one.
     * @throws ApplicationEnvironmentUnrecognized If no application environment recognizes the value.
     */
    public function isStaging(): bool;

    /**
     * Returns the Environment as a boolean.
     *
     * @return bool The environment variable value as a boolean.
     * @throws EnvironmentValueNotBoolean If the value cannot be converted to a boolean.
     */
    public function toBoolean(): bool;

    /**
     * Returns the Environment as an integer.
     *
     * @return int The environment variable value as an integer.
     * @throws EnvironmentValueNotInteger If the value cannot be converted to an integer.
     */
    public function toInteger(): int;

    /**
     * Tells whether the variable names the production environment.
     *
     * <p>The value is matched against the aliases of {@see ApplicationEnvironment::PRODUCTION}, regardless of
     * casing and of surrounding whitespace.</p>
     *
     * @return bool True if the value is an alias of the production environment, false if it names another one.
     * @throws ApplicationEnvironmentUnrecognized If no application environment recognizes the value.
     */
    public function isProduction(): bool;

    /**
     * Tells whether the variable names the development environment.
     *
     * <p>The value is matched against the aliases of {@see ApplicationEnvironment::DEVELOPMENT}, regardless of
     * casing and of surrounding whitespace.</p>
     *
     * @return bool True if the value is an alias of the development environment, false if it names another one.
     * @throws ApplicationEnvironmentUnrecognized If no application environment recognizes the value.
     */
    public function isDevelopment(): bool;
}
