# Environment Variable

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/environment-variable/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [EnvironmentVariable](#environmentvariable)
    + [ApplicationEnvironment](#applicationenvironment)
    + [Environment](#environment)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

[Environment Variable](https://tiny-blocks.github.io/environment-variable/) reads environment variables as typed values.
A variable converts to string, integer, float, boolean, or list of strings, and a value that does not fit the type
raises an exception instead of being coerced. It also tells which environment the application runs in, such as local or
production.

A name that starts with `HTTP_` is never read from a request header, as
[the FAQ](#02-why-is-a-name-that-starts-with-http_-read-from-fewer-sources) explains. The library does not load `.env`
files.

## Installation

```bash
composer require tiny-blocks/environment-variable
```

## How to use

Read a variable by its name, and convert it to the type that the application needs.

```php
<?php

declare(strict_types=1);

use TinyBlocks\EnvironmentVariable\EnvironmentVariable;

$_ENV['DEBUG'] = 'on';
$_ENV['APP_ENV'] = 'production';
$_ENV['TAX_RATE'] = '0.15';
$_ENV['DATABASE_PORT'] = '3306';

EnvironmentVariable::from(name: 'DEBUG')->toBoolean();         # true
EnvironmentVariable::from(name: 'APP_ENV')->isProduction();    # true
EnvironmentVariable::from(name: 'TAX_RATE')->toFloat();        # 0.15
EnvironmentVariable::from(name: 'DATABASE_PORT')->toInteger(); # 3306
```

The short examples below use these variables and the classes of the same namespace, `TinyBlocks\EnvironmentVariable`.

The exceptions are in `TinyBlocks\EnvironmentVariable\Exceptions`, and all of them extend `InvalidArgumentException`.
Neither the message nor the frames of this library in the stack trace show the value, so a failed read of a secret does
not put it in the logs.

### EnvironmentVariable

A variable with the text of its value. It implements [Environment](#environment).

The value comes from the first source that has the variable:

1. `$_ENV`
2. `$_SERVER`
3. The process environment, as `getenv` reads it.

An entry of `$_ENV` or `$_SERVER` that is not a scalar, such as an array, is skipped.

`putenv` does not change a value that `$_ENV` or `$_SERVER` already holds, as they normally do for a variable set before
PHP started. Assign to `$_ENV` to replace it.

#### EnvironmentVariable::from

Reads a variable that must exist.

```php
EnvironmentVariable::from(name: 'DATABASE_PORT')->toString(); # 3306
```

Raises `EnvironmentVariableMissing` when no source has the variable.

#### EnvironmentVariable::fromOrDefault

Reads a variable that may not exist, and uses the default when it does not. The default is a text, converted like any
other value. It is an empty string when omitted.

```php
EnvironmentVariable::fromOrDefault(name: 'CACHE_PORT', defaultValueIfNotFound: '6379')->toInteger(); # 6379
EnvironmentVariable::fromOrDefault(name: 'CACHE_HOST')->toString() === '';                           # true
```

A variable that exists with an empty value stays empty and does not use the default.

#### EnvironmentVariable::hasValue

Tells whether the variable has something in it. An empty string, whitespace, and the text `null` in any letter case do
not count. Any other value does, `false` and `0` included.

```php
$_ENV['RETRIES'] = '0';
EnvironmentVariable::from(name: 'RETRIES')->hasValue();          # true
EnvironmentVariable::fromOrDefault(name: 'TIMEOUT')->hasValue(); # false
```

#### EnvironmentVariable::isLocal

Tells whether the value is an alias of `LOCAL`, in the table of [ApplicationEnvironment](#applicationenvironment). The
code never compares texts.

```php
EnvironmentVariable::from(name: 'APP_ENV')->isLocal(); # false
```

Raises `ApplicationEnvironmentUnrecognized` when the value is not in that table, the empty string included. The message
lists the accepted aliases.

#### EnvironmentVariable::isTest

Tells whether the value is an alias of `TEST`.

```php
$_ENV['CI_STAGE'] = 'testing';
EnvironmentVariable::from(name: 'CI_STAGE')->isTest(); # true
```

Raises `ApplicationEnvironmentUnrecognized` as [EnvironmentVariable::isLocal](#environmentvariableislocal) does.

#### EnvironmentVariable::isDevelopment

Tells whether the value is an alias of `DEVELOPMENT`.

```php
$_ENV['API_ENV'] = 'Dev';
EnvironmentVariable::from(name: 'API_ENV')->isDevelopment(); # true
```

Raises `ApplicationEnvironmentUnrecognized` as [EnvironmentVariable::isLocal](#environmentvariableislocal) does.

#### EnvironmentVariable::isStaging

Tells whether the value is an alias of `STAGING`.

```php
EnvironmentVariable::fromOrDefault(name: 'WORKER_ENV', defaultValueIfNotFound: 'stage')->isStaging(); # true
```

Raises `ApplicationEnvironmentUnrecognized` as [EnvironmentVariable::isLocal](#environmentvariableislocal) does.

#### EnvironmentVariable::isProduction

Tells whether the value is an alias of `PRODUCTION`.

```php
EnvironmentVariable::from(name: 'APP_ENV')->isProduction(); # true
```

Raises `ApplicationEnvironmentUnrecognized` as [EnvironmentVariable::isLocal](#environmentvariableislocal) does.

#### EnvironmentVariable::toString

Returns the value exactly as it is, whitespace included.

```php
$_ENV['GREETING'] = ' hello ';
EnvironmentVariable::from(name: 'GREETING')->toString() === ' hello '; # true
```

#### EnvironmentVariable::toInteger

Returns an integer. Only a whole decimal number is accepted, with an optional sign and no leading zeros. Whitespace
around it is ignored.

```php
EnvironmentVariable::from(name: 'DATABASE_PORT')->toInteger(); # 3306
```

Raises `EnvironmentValueNotInteger` for any other text, such as `1.0` or an empty value, and for a number outside the
range of `int`, which is never truncated.

#### EnvironmentVariable::toFloat

Returns a float. The decimal separator is `.`, and an exponent such as `1e3` is accepted. Whitespace around the number
is ignored.

```php
EnvironmentVariable::from(name: 'TAX_RATE')->toFloat(); # 0.15
```

Raises `EnvironmentValueNotFloat` for any other text, such as `1,000` or an empty value.

#### EnvironmentVariable::toBoolean

Returns a boolean. The letter case and the whitespace around the value do not count.

| Value                                       | Result  |
|---------------------------------------------|---------|
| `1`, `true`, `on`, `yes`                    | `true`  |
| `0`, `false`, `off`, `no`, the empty string | `false` |

```php
EnvironmentVariable::from(name: 'DEBUG')->toBoolean(); # true
```

Raises `EnvironmentValueNotBoolean` for any other text. Check
[EnvironmentVariable::hasValue](#environmentvariablehasvalue) first when an empty variable must not be read as `false`.

#### EnvironmentVariable::toList

Returns the texts between the commas, in order. The whitespace around each one is ignored, and an empty one is dropped,
so an empty value gives an empty list. There is no escape, so a text cannot hold a comma.

```php
$_ENV['ALLOWED_ORIGINS'] = 'https://a.example, https://b.example';
EnvironmentVariable::from(name: 'ALLOWED_ORIGINS')->toList(); # ['https://a.example', 'https://b.example']
```

#### EnvironmentVariable::toApplicationEnvironment

Returns the case of [ApplicationEnvironment](#applicationenvironment), for example to use it in a `match`.

```php
$environment = EnvironmentVariable::from(name: 'APP_ENV')->toApplicationEnvironment();
$logLevel = match ($environment) { ApplicationEnvironment::PRODUCTION => 'warning', default => 'debug' }; # warning
```

Raises `ApplicationEnvironmentUnrecognized` as [EnvironmentVariable::isLocal](#environmentvariableislocal) does.

### ApplicationEnvironment

An enum with the environments an application runs in. Each one has aliases, which a variable such as `APP_ENV` can hold.
The letter case and the whitespace around an alias do not count.

| Case          | Value         | Aliases                                       |
|---------------|---------------|-----------------------------------------------|
| `LOCAL`       | `local`       | `local`, `localhost`                          |
| `TEST`        | `test`        | `test`, `testing`                             |
| `DEVELOPMENT` | `development` | `development`, `dev`, `develop`               |
| `STAGING`     | `staging`     | `staging`, `stage`, `homolog`, `homologation` |
| `PRODUCTION`  | `production`  | `production`, `prod`                          |

#### ApplicationEnvironment::fromAlias

Returns the case for an alias that does not come from an environment variable.

```php
ApplicationEnvironment::fromAlias(alias: 'Homolog'); # ApplicationEnvironment::STAGING
```

Raises `ApplicationEnvironmentUnrecognized` when no environment has the alias.

#### ApplicationEnvironment::aliases

Returns the aliases of the case, in lowercase.

```php
ApplicationEnvironment::STAGING->aliases(); # ['staging', 'stage', 'homolog', 'homologation']
```

#### ApplicationEnvironment::isLocal

Tells whether the case is `LOCAL`.

```php
ApplicationEnvironment::fromAlias(alias: 'localhost')->isLocal(); # true
```

#### ApplicationEnvironment::isTest

Tells whether the case is `TEST`.

```php
ApplicationEnvironment::from('test')->isTest(); # true
```

#### ApplicationEnvironment::isDevelopment

Tells whether the case is `DEVELOPMENT`.

```php
ApplicationEnvironment::fromAlias(alias: 'develop')->isDevelopment(); # true
```

#### ApplicationEnvironment::isStaging

Tells whether the case is `STAGING`.

```php
ApplicationEnvironment::fromAlias(alias: 'Homolog')->isStaging(); # true
```

#### ApplicationEnvironment::isProduction

Tells whether the case is `PRODUCTION`.

```php
ApplicationEnvironment::fromAlias(alias: 'prod')->isProduction(); # true
ApplicationEnvironment::STAGING->isProduction();                  # false
```

### Environment

The interface of [EnvironmentVariable](#environmentvariable), for the type of a parameter. It has the methods above,
except `toList` and `toApplicationEnvironment`, which are only in `EnvironmentVariable`.

## FAQ

### 01. Why does an unknown environment raise instead of returning `false`?

Because `false` would hide a typo. With `APP_ENV=prd`, `isProduction()` would return `false`, and the application would
run in production with the settings of another environment. The exception stops it at the first read.

### 02. Why is a name that starts with `HTTP_` read from fewer sources?

Web servers deliver request headers under these names, so a `Token` header arrives as `HTTP_TOKEN`. A client could
[set a variable](https://httpoxy.org) this way. For those names, the library reads only the sources that the request did
not fill:

| Where PHP runs                           | Sources                                |
|------------------------------------------|----------------------------------------|
| CLI, built-in server, or Apache module   | `$_ENV`, then the process environment. |
| PHP-FPM, `variables_order` without `E`   | `$_ENV`, then the process environment. |
| PHP-FPM, `variables_order` with `E`      | Only the process environment.          |
| Plain CGI, `variables_order` without `E` | Only `$_ENV`.                          |
| Plain CGI, `variables_order` with `E`    | None, so the variable does not exist.  |

Any other FastCGI server follows the rows of PHP-FPM.

A `.env` loader often writes only to `$_ENV` and `$_SERVER`. To read an `HTTP_` name from it under PHP-FPM, set
`variables_order` to `GPCS`, because PHP includes the `E` when there is no `php.ini` file. The simplest choice is not to
start configuration names with `HTTP_`.

### 03. Which other names come from the request?

A few names come from the request without the `HTTP_` prefix, such as `CONTENT_TYPE`, `CONTENT_LENGTH`, `QUERY_STRING`,
and `REQUEST_URI`. They are read like any other, so do not use them for configuration.

## License

**Environment Variable** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
