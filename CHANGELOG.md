# Changelog

All notable changes to this project are documented here.

## 13.0.1 - Unreleased

### Fixed

- The README and Basic Usage examples validate with a FormRequest and cast form input before building the Data object; they no longer throw a `TypeError` for form fields such as `quantity=2`. The order example casts its items the same way.
- AI ready: the docs say Laravel 13 runs Boost 2 (2.2.3+), which installs the guideline and the `architecture-development` skill, and how `boost.json` selects them with `--no-interaction`. The skill covers casting form input and the strict-typed stubs.
- Static analysis passes on PHP 8.4 and 8.5: `Data` types its internal reflection as `ReflectionClass<Data>`. No behavior change.

### Changed

- The generator stubs start with `declare(strict_types=1);`. Existing classes and published stubs are not changed.

### Added

- An upgrade guide at the end of the documentation.

## 13.0.0 - 2026-11-30

`13.x` supports Laravel 13 on PHP 8.3, 8.4 and 8.5.

### Compatibility

- Laravel 13.0+ on PHP 8.3, 8.4 and 8.5.
- The same API, generators and behavior as 12.0.0.

## 12.0.0 - 2026-11-30

`12.x` supports Laravel 12 on PHP 8.2, 8.3, 8.4 and 8.5.

### Compatibility

- Laravel 12.0+ on PHP 8.2, 8.3, 8.4 and 8.5.
- The same API, generators and behavior as 11.0.0.

## 11.0.0 - 2026-11-30

`11.x` supports Laravel 11 on PHP 8.2, 8.3 and 8.4.

### Compatibility

- Laravel 11.0+ on PHP 8.2, 8.3 and 8.4.
- The same API, generators and behavior as 10.0.0.

## 10.0.0 - 2026-11-30

`10.x` supports Laravel 10 on PHP 8.1, 8.2 and 8.3.

### Compatibility

- Laravel 10.0+ on PHP 8.1, 8.2 and 8.3.
- The same API, generators and behavior as 9.0.0.

### Added

- AI ready: Laravel Boost resources, a guideline (`resources/boost/guidelines/core.blade.php`) and an `architecture-development` skill, installed with `php artisan boost:install`.

## 9.0.0 - 2026-11-30

`9.x` supports Laravel 9 on PHP 8.0, 8.1 and 8.2.

### Compatibility

- Laravel 9.33+ on PHP 8.0, 8.1 and 8.2: 9.33 is the first Laravel 9 release that requires a Carbon release working on PHP 8.2.
- The same API, generators and behavior as 8.0.0.

## 8.0.0 - 2026-11-30

`8.x` supports Laravel 8 on PHP 8.0 and 8.1.

### Compatibility

- Laravel 8.75+ on PHP 8.0 and 8.1.
- The same API, generators and behavior as 7.0.0.

## 7.0.0 - 2026-11-30

`7.x` supports Laravel 7 on PHP 8.0.

### Compatibility

- Laravel 7.30+ on PHP 8.0.
- The same API, generators and behavior as 6.0.0.
- The test suite runs on Pest.

## 6.0.0 - 2026-11-30

### Added

- `Action`, `Task` and `Service` base classes with `make()`, which resolves the class through the container with named constructor overrides. `Action` and `Task` are invokable: `__invoke()` forwards to the class's own public `handle()`.
- `Action::tasks()`, which sends a payload through Laravel's pipeline (class names, parameterized pipe strings, instances, closures and invokable objects).
- `Data`: `fromArray()`, `fromRequest()` (validated input of a FormRequest, all input otherwise), `fromModel()`, `toArray()`, `toJson()`, `jsonSerialize()` and `with()`. Hydration goes through the constructor with strict types, nested Data and the `DataCollection`, `MapName` and `Hidden` attributes.
- `Context`, an empty base class for explicit execution state.
- `make:action`, `make:task` (`--pipeline`), `make:service` (`--business`, `--integration`, `--boundary`), `make:data` and `make:context`, with `--path` and `--force`. The namespace comes from the application's `composer.json` PSR-4 mapping. Stubs are published to `stubs/architecture` (tags `pharaonic`, `laravel-architecture`, `pharaonic-stubs`, `architecture-stubs`).
