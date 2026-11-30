# Changelog

All notable changes to this project are documented here.

## 6.0.0 - Unreleased

### Added

- `Action`, `Task` and `Service` base classes with `make()`, which resolves the class through the container with named constructor overrides. `Action` and `Task` are invokable: `__invoke()` forwards to the class's own public `handle()`.
- `Action::tasks()`, which sends a payload through Laravel's pipeline (class names, parameterized pipe strings, instances, closures and invokable objects).
- `Data`: `fromArray()`, `fromRequest()` (validated input of a FormRequest, all input otherwise), `fromModel()`, `toArray()`, `toJson()`, `jsonSerialize()` and `with()`. Hydration goes through the constructor with strict types, nested Data and the `DataCollection`, `MapName` and `Hidden` attributes.
- `Context`, an empty base class for explicit execution state.
- `make:action`, `make:task` (`--pipeline`), `make:service` (`--business`, `--integration`, `--boundary`), `make:data` and `make:context`, with `--path` and `--force`. The namespace comes from the application's `composer.json` PSR-4 mapping. Stubs are published to `stubs/architecture` (tags `pharaonic`, `laravel-architecture`, `pharaonic-stubs`, `architecture-stubs`).
