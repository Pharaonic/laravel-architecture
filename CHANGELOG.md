# Changelog

All notable changes to this project are documented here.

## 8.0.1 - 2026-12-03

### Fixed

- `Data::fromRequest()` reads a FormRequest's validated input as an array, the same way on every line.
- The README and Basic Usage examples validate with a FormRequest and cast form input before building the Data object; they no longer throw a `TypeError` for form fields such as `quantity=2`. The order example casts its items the same way.

### Changed

- The generator stubs start with `declare(strict_types=1);`. Existing classes and published stubs are not changed.

### Added

- An upgrade guide at the end of the documentation.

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
