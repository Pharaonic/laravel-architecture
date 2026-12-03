## Upgrade Guide

### Within 13.x

13.0.0 is the first release of the `13.x` line, with the same API as 6.0.0, so there is nothing to migrate from. Later 13.x releases keep its API: update with `composer update pharaonic/laravel-architecture`.

- **13.0.1:** classes written by the generators now start with `declare(strict_types=1);`. Classes you already generated, and stubs you published to `stubs/architecture`, are not changed. Add the declaration to a published stub when you want the same for new classes.

### Between Laravel lines

Every Laravel major has its own line (`6.x` for Laravel 6 … `13.x` for Laravel 13) with the same package code. When you upgrade Laravel, require the line of the new major, for example on Laravel 13:

```bash title="Terminal" no-line-numbers
composer require pharaonic/laravel-architecture:^13.0
```

No code change is needed between lines. Re-publish the stubs only if you want the newer package versions; `--force` overwrites the copies you customized:

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=architecture-stubs --force
```
