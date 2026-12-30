<?php

declare(strict_types=1);

namespace Test\TinyBlocks\EnvironmentVariable\Unit;

use Closure;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\EnvironmentVariable\ApplicationEnvironment;
use TinyBlocks\EnvironmentVariable\Environment;
use TinyBlocks\EnvironmentVariable\EnvironmentVariable;
use TinyBlocks\EnvironmentVariable\Exceptions\ApplicationEnvironmentUnrecognized;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentValueNotBoolean;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentValueNotFloat;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentValueNotInteger;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentVariableMissing;
use TypeError;

final class EnvironmentVariableTest extends TestCase
{
    private const array MANAGED_VARIABLES = [
        'MY_VAR',
        'APP_ENV',
        'VALID_INT',
        'INVALID_INT',
        'VALID_FLOAT',
        'INVALID_BOOL',
        'NON_EXISTENT',
        'NULL_VALUE',
        'HTTP_PROXY',
        'HTTP_TOKEN',
        'LIST_VALUE',
        'EMPTY_STRING',
        'VALID_STRING',
        'NEGATIVE_INT',
        'NUMERIC_TRUE',
        'BOOLEAN_TRUE',
        'STRING_VALUE',
        'INTEGER_ZERO',
        'NUMERIC_FALSE',
        'BOOLEAN_FALSE',
        'INVALID_FLOAT',
        'NON_SCALAR_ENV',
        'NUMERIC_STRING',
        'NEGATIVE_FLOAT',
        'REQUEST_METHOD',
        'ENV_AND_PROCESS',
        'NON_EXISTENT_VAR',
        'INTEGER_POSITIVE',
        'INTEGER_NEGATIVE',
        'INTEGER_AS_FLOAT',
        'SCIENTIFIC_FLOAT',
        'NON_SCALAR_SERVER',
        'BOTH_SUPERGLOBALS',
        'STRING_WITH_SPACES',
        'FROM_ENV_SUPERGLOBAL',
        'NON_EXISTENT_MY_VAR',
        'FROM_SERVER_SUPERGLOBAL'
    ];

    private const string UNRECOGNIZED_MESSAGE = 'Application environment is not recognized. Accepted aliases are '
        . '<local, localhost, test, testing, development, dev, develop, staging, stage, homolog, homologation, '
        . 'production, prod>.';

    protected function setUp(): void
    {
        ini_set('zend.exception_ignore_args', '0');
        ini_set('zend.exception_string_param_max_len', '1000');
    }

    protected function tearDown(): void
    {
        ini_restore('zend.exception_ignore_args');
        ini_restore('zend.exception_string_param_max_len');

        foreach (self::MANAGED_VARIABLES as $variable) {
            putenv($variable);
            unset($_ENV[$variable], $_SERVER[$variable]);
        }
    }

    #[DataProvider('failedReadsDataProvider')]
    public function testReadWhenItFailsThenStackTraceOmitsTheValue(Closure $read): void
    {
        /** @Given the environment variable holds a value that must not leak */
        putenv('MY_VAR=s3cr3t-value');

        try {
            /** @When reading it as something the value does not represent */
            $read(EnvironmentVariable::from(name: 'MY_VAR'));
        } catch (InvalidArgumentException $exception) {
            /** @Then the stack trace names the library call without the value */
            self::assertStringContainsString('EnvironmentVariable->', $exception->getTraceAsString());
            self::assertStringNotContainsString('s3cr3t-value', $exception->getTraceAsString());
        }
    }

    #[DataProvider('hasValueDataProvider')]
    public function testHasValueWhenValueIsMeaningfulThenReturnsTrue(string $value, string $variable): void
    {
        /** @Given the environment variable is set with a meaningful value */
        putenv(sprintf('%s=%s', $variable, $value));

        /** @When checking if the environment variable has a value */
        $actual = EnvironmentVariable::from(name: $variable)->hasValue();

        /** @Then the check reports the presence of a value */
        self::assertTrue($actual);
    }

    #[DataProvider('listConversionDataProvider')]
    public function testToListWhenValueHoldsTextsThenReturnsThemInOrder(string $value, array $expected): void
    {
        /** @Given the environment variable holds texts separated by commas */
        putenv(sprintf('%s=%s', 'LIST_VALUE', $value));

        /** @When converting the environment variable to a list */
        $actual = EnvironmentVariable::from(name: 'LIST_VALUE')->toList();

        /** @Then the list holds each text in the order of the value, without padding or empty texts */
        self::assertSame($expected, $actual);
    }

    #[DataProvider('floatConversionDataProvider')]
    public function testToFloatWhenValueIsNumericThenReturnsExpectedFloat(
        string $value,
        string $variable,
        float $expected
    ): void {
        /** @Given the environment variable is set with a numeric string */
        putenv(sprintf('%s=%s', $variable, $value));

        /** @When converting the environment variable to float */
        $actual = EnvironmentVariable::from(name: $variable)->toFloat();

        /** @Then the returned float matches the expected value */
        self::assertSame($expected, $actual);
    }

    #[DataProvider('stringConversionDataProvider')]
    public function testToStringWhenValuePresentThenReturnsExpectedString(
        string|bool $value,
        string $variable,
        string $expected
    ): void {
        /** @Given the environment variable is set with the given raw value */
        putenv(sprintf('%s=%s', $variable, $value));

        /** @When converting the environment variable to string */
        $actual = EnvironmentVariable::from(name: $variable)->toString();

        /** @Then the returned string matches the expected representation */
        self::assertSame($expected, $actual);
    }

    public function testFromOrDefaultWhenVariableMissingThenReturnsDefault(): void
    {
        /** @Given the environment variable does not exist */
        $variable = 'NON_EXISTENT_MY_VAR';

        /** @When requesting the variable with a default value */
        $actual = EnvironmentVariable::fromOrDefault(name: $variable, defaultValueIfNotFound: '0');

        /** @Then the returned instance exposes the default value */
        self::assertSame(0, $actual->toInteger());
    }

    public function testFromWhenNonScalarInEnvSuperglobalThenThrowsMissing(): void
    {
        /** @Given a non-scalar entry in $_ENV */
        $_ENV['NON_SCALAR_ENV'] = ['nested' => 'value'];

        /** @Then a missing environment variable exception is expected */
        $this->expectException(EnvironmentVariableMissing::class);

        /** @When reading the environment variable */
        EnvironmentVariable::from(name: 'NON_SCALAR_ENV');
    }

    #[DataProvider('hasNoValueDataProvider')]
    public function testHasValueWhenValueIsAbsentOrNullLikeThenReturnsFalse(?string $value, string $variable): void
    {
        /** @Given the environment variable is set with a null-like value */
        putenv(sprintf('%s=%s', $variable, $value));

        /** @When checking if the environment variable has a value */
        $actual = EnvironmentVariable::from(name: $variable)->hasValue();

        /** @Then the check reports the absence of a value */
        self::assertFalse($actual);
    }

    public function testFromWhenNonScalarInServerSuperglobalThenThrowsMissing(): void
    {
        /** @Given a non-scalar entry in $_SERVER */
        $_SERVER['NON_SCALAR_SERVER'] = ['nested' => 'value'];

        /** @Then a missing environment variable exception is expected */
        $this->expectException(EnvironmentVariableMissing::class);

        /** @When reading the environment variable */
        EnvironmentVariable::from(name: 'NON_SCALAR_SERVER');
    }

    #[DataProvider('integerConversionDataProvider')]
    public function testToIntegerWhenValueIsNumericThenReturnsExpectedInteger(
        string $value,
        string $variable,
        int $expected
    ): void {
        /** @Given the environment variable is set with a numeric string */
        putenv(sprintf('%s=%s', $variable, $value));

        /** @When converting the environment variable to integer */
        $actual = EnvironmentVariable::from(name: $variable)->toInteger();

        /** @Then the returned integer matches the expected value */
        self::assertSame($expected, $actual);
    }

    public function testFromOrDefaultWhenVariableExistsThenReturnsExistingValue(): void
    {
        /** @Given the environment variable exists with an existing value */
        putenv(sprintf('%s=%s', 'MY_VAR', 'existing_value'));

        /** @When requesting the variable with a default value */
        $actual = EnvironmentVariable::fromOrDefault(name: 'MY_VAR', defaultValueIfNotFound: 'default_value');

        /** @Then the returned instance exposes the existing value */
        self::assertSame('existing_value', $actual->toString());
    }

    public function testFromWhenHeaderNameIsSetByApplicationThenReturnsItsValue(): void
    {
        /** @Given a name of the HTTP_ namespace that the application wrote to $_ENV */
        $_ENV['HTTP_TOKEN'] = 'from-application';

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'HTTP_TOKEN')->toString();

        /** @Then the value of the application is returned */
        self::assertSame('from-application', $actual);
    }

    public function testFromWhenPresentInBothSuperglobalsThenEnvSuperglobalWins(): void
    {
        /** @Given a value available in $_ENV */
        $_ENV['BOTH_SUPERGLOBALS'] = 'from-env';

        /** @And a different value available in $_SERVER under the same name */
        $_SERVER['BOTH_SUPERGLOBALS'] = 'from-server';

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'BOTH_SUPERGLOBALS')->toString();

        /** @Then the value from $_ENV takes precedence */
        self::assertSame('from-env', $actual);
    }

    public function testFromWhenScalarPresentInEnvSuperglobalThenValueIsCoerced(): void
    {
        /** @Given a non-string scalar available only in $_ENV */
        $_ENV['FROM_ENV_SUPERGLOBAL'] = 42;

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'FROM_ENV_SUPERGLOBAL')->toString();

        /** @Then the value from $_ENV is coerced to string */
        self::assertSame('42', $actual);
    }

    public function testFromWhenRequestFillsEnvSuperglobalThenHeaderNameIsMissing(): void
    {
        /** @Given a request that fills $_ENV */
        $_ENV['REQUEST_METHOD'] = 'GET';

        /** @And a request header mapped into $_ENV under the HTTP_ namespace */
        $_ENV['HTTP_TOKEN'] = 'from-request';

        /** @Then a missing environment variable exception is expected */
        $this->expectException(EnvironmentVariableMissing::class);

        /** @When reading the environment variable */
        EnvironmentVariable::from(name: 'HTTP_TOKEN');
    }

    #[DataProvider('booleanConversionDataProvider')]
    public function testToBooleanWhenValueIsBooleanLikeThenReturnsExpectedBoolean(
        string $value,
        string $variable,
        bool $expected
    ): void {
        /** @Given the environment variable is set with a boolean-like value */
        putenv(sprintf('%s=%s', $variable, $value));

        /** @When converting the environment variable to boolean */
        $actual = EnvironmentVariable::from(name: $variable)->toBoolean();

        /** @Then the returned boolean matches the expected value */
        self::assertSame($expected, $actual);
    }

    public function testFromWhenScalarPresentInServerSuperglobalThenValueIsCoerced(): void
    {
        /** @Given a non-string scalar available only in $_SERVER */
        $_SERVER['FROM_SERVER_SUPERGLOBAL'] = 7;

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'FROM_SERVER_SUPERGLOBAL')->toString();

        /** @Then the value from $_SERVER is coerced to string */
        self::assertSame('7', $actual);
    }

    #[DataProvider('environmentsDataProvider')]
    public function testToApplicationEnvironmentWhenValueIsAliasThenReturnsItsCase(
        string $alias,
        ApplicationEnvironment $expected
    ): void {
        /** @Given the APP_ENV environment variable holds an alias of an application environment */
        putenv(sprintf('%s=%s', 'APP_ENV', $alias));

        /** @When converting the environment variable to an application environment */
        $actual = EnvironmentVariable::from(name: 'APP_ENV')->toApplicationEnvironment();

        /** @Then the case that recognizes the alias is returned */
        self::assertSame($expected, $actual);
    }

    public function testFromOrDefaultWhenCallIsRefusedThenStackTraceOmitsTheDefault(): void
    {
        /** @Given a default value that must not leak */
        $defaultValue = 's3cr3t-value';

        try {
            /** @When the call is refused because the name is not a string */
            EnvironmentVariable::fromOrDefault(name: null, defaultValueIfNotFound: $defaultValue);
        } catch (TypeError $exception) {
            /** @Then the stack trace names the call without the default value */
            self::assertStringContainsString('fromOrDefault(', $exception->getTraceAsString());
            self::assertStringNotContainsString($defaultValue, $exception->getTraceAsString());
        }
    }

    public function testFromWhenRequestScopedNameIsSetInProcessThenProcessValueWins(): void
    {
        /** @Given a request header mapped into $_SERVER under the HTTP_ namespace */
        $_SERVER['HTTP_PROXY'] = 'http://attacker.example.com';

        /** @And the same name present in the process environment */
        putenv(sprintf('%s=%s', 'HTTP_PROXY', 'http://proxy.internal'));

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'HTTP_PROXY')->toString();

        /** @Then the process value is returned and the request header is ignored */
        self::assertSame('http://proxy.internal', $actual);
    }

    public function testFromWhenPresentInEnvSuperglobalAndProcessThenSuperglobalWins(): void
    {
        /** @Given a value available in $_ENV */
        $_ENV['ENV_AND_PROCESS'] = 'from-env';

        /** @And a different value present in the process environment */
        putenv(sprintf('%s=%s', 'ENV_AND_PROCESS', 'from-process'));

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'ENV_AND_PROCESS')->toString();

        /** @Then the value from $_ENV takes precedence */
        self::assertSame('from-env', $actual);
    }

    public function testFromWhenRequestFillsEnvSuperglobalThenOrdinaryNameIsStillRead(): void
    {
        /** @Given a request that fills $_ENV */
        $_ENV['REQUEST_METHOD'] = 'GET';

        /** @And a name outside the HTTP_ namespace available only in $_ENV */
        $_ENV['MY_VAR'] = 'from-env';

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'MY_VAR')->toString();

        /** @Then the value from $_ENV is returned */
        self::assertSame('from-env', $actual);
    }

    public function testFromWhenRequestFillsProcessEnvironmentThenHeaderNameIsMissing(): void
    {
        /** @Given a request that fills the process environment */
        putenv('REQUEST_METHOD=GET');

        /** @And a request header mapped into the process environment under the HTTP_ namespace */
        putenv('HTTP_TOKEN=from-request');

        /** @Then a missing environment variable exception is expected */
        $this->expectException(EnvironmentVariableMissing::class);

        /** @When reading the environment variable */
        EnvironmentVariable::from(name: 'HTTP_TOKEN');
    }

    public function testFromWhenVariableIsMissingThenThrowsEnvironmentVariableMissing(): void
    {
        /** @Given the environment variable does not exist */
        $variable = 'NON_EXISTENT';

        /** @Then a missing environment variable exception is expected */
        $this->expectException(EnvironmentVariableMissing::class);
        $this->expectExceptionMessage('Environment variable <NON_EXISTENT> is missing.');

        /** @When requesting the missing environment variable */
        EnvironmentVariable::from(name: $variable);
    }

    public function testToFloatWhenValueIsNotNumericThenThrowsEnvironmentValueNotFloat(): void
    {
        /** @Given the environment variable holds a non-numeric value */
        putenv(sprintf('%s=%s', 'INVALID_FLOAT', 'invalid-value'));

        /** @Then an invalid float conversion exception is expected */
        $this->expectException(EnvironmentValueNotFloat::class);
        $this->expectExceptionMessage(
            'The value for environment variable <INVALID_FLOAT> is invalid for conversion to <float>.'
        );

        /** @When converting the environment variable to float */
        EnvironmentVariable::from(name: 'INVALID_FLOAT')->toFloat();
    }

    public function testFromOrDefaultWhenVariableMissingAndNoDefaultThenHasValueIsFalse(): void
    {
        /** @Given the environment variable does not exist */
        $variable = 'NON_EXISTENT_VAR';

        /** @When requesting the variable without a default value */
        $actual = EnvironmentVariable::fromOrDefault(name: $variable);

        /** @Then the returned instance reports no value */
        self::assertFalse($actual->hasValue());
    }

    public function testFromOrDefaultWhenVariableMissingAndNoDefaultThenToStringIsEmpty(): void
    {
        /** @Given the environment variable does not exist */
        $variable = 'NON_EXISTENT_VAR';

        /** @When requesting the variable without a default value */
        $actual = EnvironmentVariable::fromOrDefault(name: $variable);

        /** @Then the returned instance exposes an empty string */
        self::assertSame('', $actual->toString());
    }

    #[DataProvider('recognizedAliasesDataProvider')]
    public function testPredicatesWhenValueIsRecognizedAliasThenOnlyItsEnvironmentHolds(
        string $alias,
        array $expected
    ): void {
        /** @Given the APP_ENV environment variable holds a recognized alias, in any casing and padding */
        putenv(sprintf('%s=%s', 'APP_ENV', $alias));

        /** @And the environment variable read from it */
        $variable = EnvironmentVariable::from(name: 'APP_ENV');

        /** @When evaluating every environment predicate */
        $actual = [
            'isTest'        => $variable->isTest(),
            'isLocal'       => $variable->isLocal(),
            'isStaging'     => $variable->isStaging(),
            'isProduction'  => $variable->isProduction(),
            'isDevelopment' => $variable->isDevelopment()
        ];

        /** @Then only the predicate of the environment that recognizes the alias holds */
        self::assertSame($expected, $actual);
    }

    public function testFromWhenRequestFillsEnvSuperglobalThenHeaderNameComesFromProcess(): void
    {
        /** @Given a request that fills $_ENV */
        $_ENV['REQUEST_METHOD'] = 'GET';

        /** @And a request header mapped into $_ENV under the HTTP_ namespace */
        $_ENV['HTTP_TOKEN'] = 'from-request';

        /** @And the same name present in the process environment */
        putenv('HTTP_TOKEN=from-process');

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'HTTP_TOKEN')->toString();

        /** @Then the process value is returned and the request header is ignored */
        self::assertSame('from-process', $actual);
    }

    public function testFromWhenRequestFillsProcessEnvironmentThenOrdinaryNameIsStillRead(): void
    {
        /** @Given a request that fills the process environment */
        putenv('REQUEST_METHOD=GET');

        /** @And a name outside the HTTP_ namespace present only in the process environment */
        putenv('MY_VAR=from-process');

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'MY_VAR')->toString();

        /** @Then the process value is returned */
        self::assertSame('from-process', $actual);
    }

    public function testFromWhenRequestScopedNameOnlyInServerSuperglobalThenThrowsMissing(): void
    {
        /** @Given a request header mapped into $_SERVER under the HTTP_ namespace */
        $_SERVER['HTTP_PROXY'] = 'http://attacker.example.com';

        /** @Then a missing environment variable exception is expected */
        $this->expectException(EnvironmentVariableMissing::class);

        /** @When reading the environment variable */
        EnvironmentVariable::from(name: 'HTTP_PROXY');
    }

    public function testToIntegerWhenValueIsNotNumericThenThrowsEnvironmentValueNotInteger(): void
    {
        /** @Given the environment variable holds a non-numeric value */
        putenv(sprintf('%s=%s', 'INVALID_INT', 'invalid-value'));

        /** @Then an invalid integer conversion exception is expected */
        $this->expectException(EnvironmentValueNotInteger::class);
        $this->expectExceptionMessage(
            'The value for environment variable <INVALID_INT> is invalid for conversion to <integer>.'
        );

        /** @When converting the environment variable to integer */
        EnvironmentVariable::from(name: 'INVALID_INT')->toInteger();
    }

    public function testFromWhenRequestFillsProcessEnvironmentThenApplicationValueIsStillRead(): void
    {
        /** @Given a request that fills the process environment */
        putenv('REQUEST_METHOD=GET');

        /** @And a request header mapped into the process environment under the HTTP_ namespace */
        putenv('HTTP_TOKEN=from-request');

        /** @And the same name written by the application to $_ENV, which the request does not fill */
        $_ENV['HTTP_TOKEN'] = 'from-application';

        /** @When reading the environment variable */
        $actual = EnvironmentVariable::from(name: 'HTTP_TOKEN')->toString();

        /** @Then the value of the application is returned and the request header is ignored */
        self::assertSame('from-application', $actual);
    }

    public function testToApplicationEnvironmentWhenValueIsUnrecognizedThenThrowsUnrecognized(): void
    {
        /** @Given the APP_ENV environment variable holds a value no environment recognizes */
        putenv('APP_ENV=prd');

        /** @Then an unrecognized application environment exception is expected */
        $this->expectException(ApplicationEnvironmentUnrecognized::class);

        /** @When converting the environment variable to an application environment */
        EnvironmentVariable::from(name: 'APP_ENV')->toApplicationEnvironment();
    }

    public function testToBooleanWhenValueIsNotBooleanLikeThenThrowsEnvironmentValueNotBoolean(): void
    {
        /** @Given the environment variable holds a non-boolean-like value */
        putenv(sprintf('%s=%s', 'INVALID_BOOL', 'invalid-value'));

        /** @Then an invalid boolean conversion exception is expected */
        $this->expectException(EnvironmentValueNotBoolean::class);
        $this->expectExceptionMessage(
            'The value for environment variable <INVALID_BOOL> is invalid for conversion to <boolean>.'
        );

        /** @When converting the environment variable to boolean */
        EnvironmentVariable::from(name: 'INVALID_BOOL')->toBoolean();
    }

    public function testIsProductionWhenDefaultedToBlankThenThrowsApplicationEnvironmentUnrecognized(): void
    {
        /** @Given the APP_ENV environment variable is read without a default while it is not set */
        $variable = EnvironmentVariable::fromOrDefault(name: 'APP_ENV');

        /** @Then an unrecognized application environment exception is expected */
        $this->expectException(ApplicationEnvironmentUnrecognized::class);
        $this->expectExceptionMessage(self::UNRECOGNIZED_MESSAGE);

        /** @When telling whether the variable names the production environment */
        $variable->isProduction();
    }

    #[DataProvider('environmentPredicatesDataProvider')]
    public function testPredicateWhenValueIsUnrecognizedThenThrowsApplicationEnvironmentUnrecognized(
        Closure $predicate
    ): void {
        /** @Given the APP_ENV environment variable holds a value no environment recognizes */
        putenv(sprintf('%s=%s', 'APP_ENV', 's3cr3t-value'));

        /** @Then an unrecognized application environment exception that does not leak the value is expected */
        $this->expectException(ApplicationEnvironmentUnrecognized::class);
        $this->expectExceptionMessageMatches(sprintf('/^%s$/', preg_quote(self::UNRECOGNIZED_MESSAGE, '/')));

        /** @When evaluating an environment predicate on the variable */
        $predicate(EnvironmentVariable::from(name: 'APP_ENV'));
    }

    public static function hasValueDataProvider(): array
    {
        return [
            'String value'           => [
                'value'    => 'Hello, World!',
                'variable' => 'STRING_VALUE'
            ],
            'Integer value 0'        => [
                'value'    => '0',
                'variable' => 'INTEGER_ZERO'
            ],
            'Boolean value true'     => [
                'value'    => 'true',
                'variable' => 'BOOLEAN_TRUE'
            ],
            'Boolean value false'    => [
                'value'    => 'false',
                'variable' => 'BOOLEAN_FALSE'
            ],
            'Integer value positive' => [
                'value'    => '123',
                'variable' => 'INTEGER_POSITIVE'
            ],
            'Integer value negative' => [
                'value'    => '-1',
                'variable' => 'INTEGER_NEGATIVE'
            ]
        ];
    }

    public static function hasNoValueDataProvider(): array
    {
        return [
            'Null value'              => [
                'value'    => null,
                'variable' => 'NULL_VALUE'
            ],
            'Empty string'            => [
                'value'    => '',
                'variable' => 'EMPTY_STRING'
            ],
            'String null value'       => [
                'value'    => 'NULL',
                'variable' => 'NULL_VALUE'
            ],
            'String with only spaces' => [
                'value'    => '    ',
                'variable' => 'STRING_WITH_SPACES'
            ]
        ];
    }

    public static function failedReadsDataProvider(): array
    {
        return [
            'To float'       => ['read' => static fn(Environment $variable): float => $variable->toFloat()],
            'To boolean'     => ['read' => static fn(Environment $variable): bool => $variable->toBoolean()],
            'To integer'     => ['read' => static fn(Environment $variable): int => $variable->toInteger()],
            'Is test'        => ['read' => static fn(Environment $variable): bool => $variable->isTest()],
            'Is local'       => ['read' => static fn(Environment $variable): bool => $variable->isLocal()],
            'Is staging'     => ['read' => static fn(Environment $variable): bool => $variable->isStaging()],
            'Is production'  => ['read' => static fn(Environment $variable): bool => $variable->isProduction()],
            'Is development' => ['read' => static fn(Environment $variable): bool => $variable->isDevelopment()],
            'As environment' => [
                'read' => static fn(EnvironmentVariable $variable): ApplicationEnvironment => (
                    $variable->toApplicationEnvironment()
                )
            ]
        ];
    }

    public static function environmentsDataProvider(): array
    {
        return [
            'Test'        => ['alias' => 'testing', 'expected' => ApplicationEnvironment::TEST],
            'Local'       => ['alias' => 'localhost', 'expected' => ApplicationEnvironment::LOCAL],
            'Staging'     => ['alias' => ' Homolog ', 'expected' => ApplicationEnvironment::STAGING],
            'Production'  => ['alias' => 'PROD', 'expected' => ApplicationEnvironment::PRODUCTION],
            'Development' => ['alias' => 'dev', 'expected' => ApplicationEnvironment::DEVELOPMENT]
        ];
    }

    public static function listConversionDataProvider(): array
    {
        return [
            'One text'              => ['value' => 'orders', 'expected' => ['orders']],
            'Text zero'             => ['value' => '1,0,2', 'expected' => ['1', '0', '2']],
            'Only commas'           => ['value' => ',,', 'expected' => []],
            'Empty value'           => ['value' => '', 'expected' => []],
            'Only whitespace'       => ['value' => " \t ", 'expected' => []],
            'Whitespace inside'     => ['value' => 'new york, rio', 'expected' => ['new york', 'rio']],
            'Whitespace around'     => ['value' => " a ,\tb\n, c", 'expected' => ['a', 'b', 'c']],
            'Empty text in between' => ['value' => 'a,, ,b,', 'expected' => ['a', 'b']]
        ];
    }

    public static function floatConversionDataProvider(): array
    {
        return [
            'Float value'         => [
                'value'    => '1.5',
                'variable' => 'VALID_FLOAT',
                'expected' => 1.5
            ],
            'Integer value'       => [
                'value'    => '2',
                'variable' => 'INTEGER_AS_FLOAT',
                'expected' => 2.0
            ],
            'Negative float'      => [
                'value'    => '-0.5',
                'variable' => 'NEGATIVE_FLOAT',
                'expected' => -0.5
            ],
            'Scientific notation' => [
                'value'    => '1e3',
                'variable' => 'SCIENTIFIC_FLOAT',
                'expected' => 1000.0
            ]
        ];
    }

    public static function stringConversionDataProvider(): array
    {
        return [
            'String value'        => [
                'value'    => 'Hello, world!',
                'variable' => 'VALID_STRING',
                'expected' => 'Hello, world!'
            ],
            'Numeric string'      => [
                'value'    => '123',
                'variable' => 'NUMERIC_STRING',
                'expected' => '123'
            ],
            'Boolean true value'  => [
                'value'    => true,
                'variable' => 'BOOLEAN_TRUE',
                'expected' => '1'
            ],
            'Boolean false value' => [
                'value'    => false,
                'variable' => 'BOOLEAN_FALSE',
                'expected' => ''
            ]
        ];
    }

    public static function booleanConversionDataProvider(): array
    {
        return [
            'Numeric value one as string'   => [
                'value'    => '1',
                'variable' => 'NUMERIC_TRUE',
                'expected' => true
            ],
            'Numeric value zero as string'  => [
                'value'    => '0',
                'variable' => 'NUMERIC_FALSE',
                'expected' => false
            ],
            'Boolean true value as string'  => [
                'value'    => 'true',
                'variable' => 'BOOLEAN_TRUE',
                'expected' => true
            ],
            'Boolean false value as string' => [
                'value'    => 'false',
                'variable' => 'BOOLEAN_FALSE',
                'expected' => false
            ]
        ];
    }

    public static function integerConversionDataProvider(): array
    {
        return [
            'Integer value'    => [
                'value'    => '123',
                'variable' => 'VALID_INT',
                'expected' => 123
            ],
            'Numeric string'   => [
                'value'    => '42',
                'variable' => 'NUMERIC_STRING',
                'expected' => 42
            ],
            'Negative integer' => [
                'value'    => '-7',
                'variable' => 'NEGATIVE_INT',
                'expected' => -7
            ]
        ];
    }

    public static function recognizedAliasesDataProvider(): array
    {
        return [
            'Local'            => [
                'alias'    => 'local',
                'expected' => [
                    'isTest'        => false,
                    'isLocal'       => true,
                    'isStaging'     => false,
                    'isProduction'  => false,
                    'isDevelopment' => false
                ]
            ],
            'Localhost padded' => [
                'alias'    => ' LocalHost ',
                'expected' => [
                    'isTest'        => false,
                    'isLocal'       => true,
                    'isStaging'     => false,
                    'isProduction'  => false,
                    'isDevelopment' => false
                ]
            ],
            'Testing'          => [
                'alias'    => 'testing',
                'expected' => [
                    'isTest'        => true,
                    'isLocal'       => false,
                    'isStaging'     => false,
                    'isProduction'  => false,
                    'isDevelopment' => false
                ]
            ],
            'Dev uppercase'    => [
                'alias'    => 'DEV',
                'expected' => [
                    'isTest'        => false,
                    'isLocal'       => false,
                    'isStaging'     => false,
                    'isProduction'  => false,
                    'isDevelopment' => true
                ]
            ],
            'Homolog'          => [
                'alias'    => 'homolog',
                'expected' => [
                    'isTest'        => false,
                    'isLocal'       => false,
                    'isStaging'     => true,
                    'isProduction'  => false,
                    'isDevelopment' => false
                ]
            ],
            'Production'       => [
                'alias'    => 'production',
                'expected' => [
                    'isTest'        => false,
                    'isLocal'       => false,
                    'isStaging'     => false,
                    'isProduction'  => true,
                    'isDevelopment' => false
                ]
            ],
            'Prod with tabs'   => [
                'alias'    => "\tProd\t",
                'expected' => [
                    'isTest'        => false,
                    'isLocal'       => false,
                    'isStaging'     => false,
                    'isProduction'  => true,
                    'isDevelopment' => false
                ]
            ]
        ];
    }

    public static function environmentPredicatesDataProvider(): array
    {
        return [
            'Is test'        => ['predicate' => static fn(Environment $environment): bool => $environment->isTest()],
            'Is local'       => ['predicate' => static fn(Environment $environment): bool => $environment->isLocal()],
            'Is staging'     => ['predicate' => static fn(Environment $environment): bool => $environment->isStaging()],
            'Is production'  => [
                'predicate' => static fn(Environment $environment): bool => $environment->isProduction()
            ],
            'Is development' => [
                'predicate' => static fn(Environment $environment): bool => $environment->isDevelopment()
            ]
        ];
    }
}
