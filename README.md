# Environment Variable

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/environment-variable/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Reading a variable](#reading-a-variable)
    + [Converting the value](#converting-the-value)
    + [Checking for a value](#checking-for-a-value)
    + [Application environment](#application-environment)
    + [Handling exceptions](#handling-exceptions)
    + [Resolution order](#resolution-order)
* [License](#license)
* [Contributing](#contributing)

## Overview

Reads environment variables as typed values. A variable converts to string, integer, float, or boolean, and a value that
does not fit the type raises an exception instead of being coerced. It also tells which environment the application runs
in, such as local or production.

The library does not load `.env` files.

## Installation

```bash
composer require tiny-blocks/environment-variable
```

## How to use

### Reading a variable

`from()` raises `EnvironmentVariableMissing` when the variable does not exist. `fromOrDefault()` uses the default
instead, or an empty string when no default is given.

```php
<?php

declare(strict_types=1);

use TinyBlocks\EnvironmentVariable\EnvironmentVariable;

putenv('DATABASE_PORT=3306');

EnvironmentVariable::from(name: 'DATABASE_PORT')->toInteger(); # 3306

$host = EnvironmentVariable::fromOrDefault(name: 'DATABASE_HOST', defaultValueIfNotFound: 'localhost');

$host->toString(); # localhost
```

The default applies only when the variable does not exist. A variable that exists with an empty value stays empty.
`EnvironmentVariable` implements the `Environment` interface.

### Converting the value

| Method        | Returns  | Accepted values                                                                           | Raises                       |
|---------------|----------|-------------------------------------------------------------------------------------------|------------------------------|
| `toString()`  | `string` | Any value, returned unchanged.                                                            | Nothing                      |
| `toInteger()` | `int`    | An integer within the `int` range.                                                        | `EnvironmentValueNotInteger` |
| `toFloat()`   | `float`  | A number with `.` as the decimal separator and no thousands separator.                    | `EnvironmentValueNotFloat`   |
| `toBoolean()` | `bool`   | `1`, `true`, `on`, `yes` for true. `0`, `false`, `off`, `no`, the empty string for false. | `EnvironmentValueNotBoolean` |

```php
<?php

declare(strict_types=1);

use TinyBlocks\EnvironmentVariable\EnvironmentVariable;

putenv('DEBUG=on');
putenv('TAX_RATE=0.15');

EnvironmentVariable::from(name: 'DEBUG')->toBoolean();  # true
EnvironmentVariable::from(name: 'TAX_RATE')->toFloat(); # 0.15
```

### Checking for a value

`hasValue()` returns `false` for an empty string, for whitespace, and for the text `null` in any letter case. Values
such as `false` and `0` count as a value. Use it before `toBoolean()` when an empty variable must not read as `false`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\EnvironmentVariable\EnvironmentVariable;

putenv('DEBUG=');
putenv('RETRIES=0');

EnvironmentVariable::from(name: 'DEBUG')->hasValue();   # false
EnvironmentVariable::from(name: 'RETRIES')->hasValue(); # true
```

### Application environment

Each predicate tells whether the value is one of the aliases of its environment. Letter case and surrounding whitespace
are ignored.

```php
<?php

declare(strict_types=1);

use TinyBlocks\EnvironmentVariable\EnvironmentVariable;

putenv('APP_ENV=Homolog');

EnvironmentVariable::from(name: 'APP_ENV')->isStaging();    # true
EnvironmentVariable::from(name: 'APP_ENV')->isProduction(); # false
```

| Case          | Aliases                                       | Predicate         |
|---------------|-----------------------------------------------|-------------------|
| `LOCAL`       | `local`, `localhost`                          | `isLocal()`       |
| `TEST`        | `test`, `testing`                             | `isTest()`        |
| `DEVELOPMENT` | `development`, `dev`, `develop`               | `isDevelopment()` |
| `STAGING`     | `staging`, `stage`, `homolog`, `homologation` | `isStaging()`     |
| `PRODUCTION`  | `production`, `prod`                          | `isProduction()`  |

An unknown value, the empty string included, raises `ApplicationEnvironmentUnrecognized` from every predicate. This way
a typo such as `APP_ENV=prd` stops the application instead of running it as if it were not in production.

The `ApplicationEnvironment` enum holds the table and has the same predicates. Use it when a case is needed, for example
in a `match`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\EnvironmentVariable\ApplicationEnvironment;

ApplicationEnvironment::fromAlias(alias: 'prod')->name; # PRODUCTION
ApplicationEnvironment::STAGING->aliases();             # ["staging","stage","homolog","homologation"]
```

### Handling exceptions

Every exception is in `TinyBlocks\EnvironmentVariable\Exceptions` and extends `InvalidArgumentException`. The message
names the variable or the accepted aliases, never the value, so a failed read of a secret does not put it in the logs.

```php
<?php

declare(strict_types=1);

use TinyBlocks\EnvironmentVariable\EnvironmentVariable;
use TinyBlocks\EnvironmentVariable\Exceptions\EnvironmentValueNotInteger;

putenv('DATABASE_PORT=abc');

try {
    EnvironmentVariable::from(name: 'DATABASE_PORT')->toInteger();
} catch (EnvironmentValueNotInteger $exception) {
    echo $exception->getMessage();
    # The value for environment variable <DATABASE_PORT> is invalid for conversion to <integer>.
}
```

### Resolution order

The value comes from the first source that holds the variable: `$_ENV`, then `$_SERVER`, then the process environment.

Web servers copy request headers into `$_SERVER` with the `HTTP_` prefix, so a `Token` header arrives as `HTTP_TOKEN`.
For names with that prefix, the library skips `$_SERVER` and reads only `$_ENV` and the real process environment.

Under PHP-FPM, request headers also reach `$_ENV` when the `variables_order` setting contains `E`, which is the default
of PHP without a `php.ini` file. Set it to `GPCS`, or do not keep configuration in names that start with `HTTP_`.

## License

**Environment Variable** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
