# Environment Variable

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/environment-variable/blob/main/LICENSE)

Documentation: [tiny-blocks.github.io/environment-variable](https://tiny-blocks.github.io/environment-variable/)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Reading](#reading)
        - [from](#from)
        - [fromOrDefault](#fromordefault)
        - [hasValue](#hasvalue)
    + [Converting](#converting)
        - [toString](#tostring)
        - [toInteger](#tointeger)
        - [toFloat](#tofloat)
        - [toBoolean](#toboolean)
        - [toList](#tolist)
    + [Application environment](#application-environment)
        - [isProduction and the other environments](#isproduction-and-the-other-environments)
        - [toApplicationEnvironment](#toapplicationenvironment)
        - [fromAlias](#fromalias)
        - [aliases](#aliases)
    + [Sources](#sources)
        - [Resolution order](#resolution-order)
        - [Names that start with HTTP_](#names-that-start-with-http_)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Reads environment variables as typed values. A variable converts to string, integer, float, boolean, or list of strings,
and a value that does not fit the type raises an exception instead of being coerced. It also tells which environment the
application runs in, such as local or production.

A name that starts with `HTTP_` is never read from a request header, as
[Names that start with HTTP_](#names-that-start-with-http_) explains. The library does not load `.env` files.

## Installation

```bash
composer require tiny-blocks/environment-variable
```

## How to use

Read a variable by its name, and convert it to the type that the application needs. `EnvironmentVariable` implements the
`Environment` interface.

```php
<?php

declare(strict_types=1);

use TinyBlocks\EnvironmentVariable\ApplicationEnvironment;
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

The short examples below use the same imports and variables.

Every exception is in `TinyBlocks\EnvironmentVariable\Exceptions` and extends `InvalidArgumentException`. Neither its
message nor the frames of this library in the stack trace show the value, so a failed read of a secret does not put it
in the logs.

### Reading

#### from

Reads a variable that must exist.

```php
EnvironmentVariable::from(name: 'DATABASE_PORT')->toString(); # 3306
```

Raises `EnvironmentVariableMissing` when no [source](#resolution-order) has the variable.

#### fromOrDefault

Reads a variable that may not exist, and uses the default when it does not. The default is a text, converted like any
other value. It is an empty string when omitted.

```php
EnvironmentVariable::fromOrDefault(name: 'CACHE_PORT', defaultValueIfNotFound: '6379')->toInteger(); # 6379
EnvironmentVariable::fromOrDefault(name: 'CACHE_HOST')->toString();                                  # ""
```

A variable that exists with an empty value stays empty and does not use the default.

#### hasValue

Tells whether the variable has something in it. An empty string, whitespace, and the text `null` in any letter case do
not count. Any other value does, `false` and `0` included.

```php
$_ENV['RETRIES'] = '0';
EnvironmentVariable::from(name: 'RETRIES')->hasValue();          # true
EnvironmentVariable::fromOrDefault(name: 'TIMEOUT')->hasValue(); # false
```

### Converting

The numbers and booleans ignore whitespace around the value.

#### toString

Returns the value exactly as it is, whitespace included.

```php
$_ENV['GREETING'] = ' hello ';
EnvironmentVariable::from(name: 'GREETING')->toString(); # " hello "
```

#### toInteger

Returns an integer. Only a whole decimal number is accepted, with an optional sign and no leading zeros.

```php
EnvironmentVariable::from(name: 'DATABASE_PORT')->toInteger(); # 3306
```

Raises `EnvironmentValueNotInteger` for any other text, such as `1.0` or an empty value, and for a number outside the
range of `int`, which is never truncated.

#### toFloat

Returns a float. The decimal separator is `.`, and an exponent such as `1e3` is accepted.

```php
EnvironmentVariable::from(name: 'TAX_RATE')->toFloat(); # 0.15
```

Raises `EnvironmentValueNotFloat` for any other text, such as `1,000` or an empty value.

#### toBoolean

Returns a boolean. The letter case does not count.

| Value                                       | Result  |
|---------------------------------------------|---------|
| `1`, `true`, `on`, `yes`                    | `true`  |
| `0`, `false`, `off`, `no`, the empty string | `false` |

```php
EnvironmentVariable::from(name: 'DEBUG')->toBoolean(); # true
```

Raises `EnvironmentValueNotBoolean` for any other text. Check [hasValue](#hasvalue) first when an empty variable must
not be read as `false`.

#### toList

Returns the texts between the commas, in order. The whitespace around each one is ignored, and an empty one is dropped,
so an empty value gives an empty list. There is no escape, so a text cannot hold a comma.

```php
$_ENV['ALLOWED_ORIGINS'] = 'https://a.example, https://b.example';
EnvironmentVariable::from(name: 'ALLOWED_ORIGINS')->toList(); # ['https://a.example', 'https://b.example']
```

### Application environment

A variable such as `APP_ENV` names the environment by one of its aliases. The letter case and the whitespace around it
do not count.

| `ApplicationEnvironment` | Aliases                                       | Predicate         |
|--------------------------|-----------------------------------------------|-------------------|
| `LOCAL`                  | `local`, `localhost`                          | `isLocal()`       |
| `TEST`                   | `test`, `testing`                             | `isTest()`        |
| `DEVELOPMENT`            | `development`, `dev`, `develop`               | `isDevelopment()` |
| `STAGING`                | `staging`, `stage`, `homolog`, `homologation` | `isStaging()`     |
| `PRODUCTION`             | `production`, `prod`                          | `isProduction()`  |

#### isProduction and the other environments

Each predicate tells whether the value is an alias of its environment, so the code never compares texts.

```php
EnvironmentVariable::from(name: 'APP_ENV')->isProduction(); # true
EnvironmentVariable::from(name: 'APP_ENV')->isLocal();      # false
```

Raises `ApplicationEnvironmentUnrecognized` from every predicate when the value is not in the table, the empty string
included. The message lists the accepted aliases.

#### toApplicationEnvironment

Returns the case of the `ApplicationEnvironment` enum, for example to use it in a `match`.

```php
$environment = EnvironmentVariable::from(name: 'APP_ENV')->toApplicationEnvironment();
$logLevel = match ($environment) { ApplicationEnvironment::PRODUCTION => 'warning', default => 'debug' }; # warning
```

Raises `ApplicationEnvironmentUnrecognized` for the same values as the predicates.

#### fromAlias

Returns the case for an alias that does not come from an environment variable. The enum has the same predicates.

```php
$environment = ApplicationEnvironment::fromAlias(alias: 'Homolog'); # ApplicationEnvironment::STAGING
$environment->isStaging();                                          # true
```

Raises `ApplicationEnvironmentUnrecognized` when no environment has the alias.

#### aliases

Returns the aliases of a case, in lowercase.

```php
ApplicationEnvironment::STAGING->aliases(); # ['staging', 'stage', 'homolog', 'homologation']
```

### Sources

#### Resolution order

The value comes from the first source that has the variable:

1. `$_ENV`
2. `$_SERVER`
3. The process environment, as `getenv` reads it.

An entry of `$_ENV` or `$_SERVER` that is not a scalar, such as an array, is skipped.

`putenv` does not change a value that `$_ENV` or `$_SERVER` already holds, as they normally do for a variable set before
PHP started. Assign to `$_ENV` to replace it.

#### Names that start with HTTP_

Web servers deliver request headers under these names, so a `Token` header arrives as `HTTP_TOKEN`. A client could
[set a variable](https://httpoxy.org) this way. For those names, the library reads only the sources that the request
did not fill:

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

A few more names come from the request without this prefix, such as `CONTENT_TYPE`, `CONTENT_LENGTH`, `QUERY_STRING`,
and `REQUEST_URI`. They are read like any other, so do not use them for configuration.

## FAQ

### 01. Why does an unknown environment raise instead of returning `false`?

Because `false` would hide a typo. With `APP_ENV=prd`, `isProduction()` would return `false`, and the application would
run in production with the settings of another environment. The exception stops it at the first read.

## License

**Environment Variable** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
