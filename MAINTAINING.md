# Maintaining This Package

This file records package-specific maintainer facts that are safe to keep in the public repository.

## Purpose

A lightweight architecture for Laravel applications: abstract `Action`, `Task`, `Service`, `Data` and `Context` classes and their generators, built on the container, the pipeline and Eloquent/HTTP serialization Laravel already ships. Architectural responsibilities and dependency rules are documentation only: nothing enforces them at runtime.

## Supported Laravel lines

One branch per Laravel major, from `6.x` to the newest major. Each line's PHP range, Laravel constraint, and tools follow the Pharaonic Laravel line table. All lines carry the same code.

## Core library

None.

## Public API invariants

There is no configuration. Publish tags and registered Artisan names are public API.

- Classes: `Action`, `Task`, `Service`, `Data`, `Context`, `Attributes\DataCollection`, `Attributes\MapName`, `Attributes\Hidden`, and `ArchitectureServiceProvider`. `Console\*` is `@internal`.
- `make(array $parameters = []): static` on `Action`, `Task` and `Service`; `__invoke(mixed ...$arguments): mixed` on `Action` and `Task`, forwarding to a `handle()` the base classes never declare; `protected tasks(mixed $payload, array $tasks): mixed` on `Action`.
- `Data`: `fromArray()`, `fromRequest()`, `fromModel()`, `toArray()`, `toJson($options = 0)`, `jsonSerialize()`, `with()`, and the hydration rules: constructor parameters by name or `MapName`; extra keys ignored; missing required field `InvalidArgumentException`; wrong type `TypeError` with no coercion; malformed declarations (duplicate or conflicting mappings, invalid `DataCollection`, variadic constructor, a `with()` parameter without a same-named property) `LogicException`; `with()` takes PHP names and rejects unknown keys with `InvalidArgumentException`; `toJson()` throws `JsonException`.
- Commands and their options: `make:action`, `make:task` (`--pipeline`), `make:service` (`--business`, `--integration`, `--boundary`), `make:data`, `make:context`, each with `{name}`, `--path` and `--force`. Default destinations `app/Actions`, `app/Tasks`, `app/Services/{Business,Integration,Boundary}`, `app/Data`, `app/Contexts`. Exit codes 0 and 1.
- Stub names (`action.stub`, `task.stub`, `task.pipeline.stub`, `service.stub`, `data.stub`, `context.stub`) and their `{{ namespace }}` and `{{ class }}` tokens; published copies in `stubs/architecture` replace them by name.
- Publish tags: `pharaonic`, `laravel-architecture`, `pharaonic-stubs`, and `architecture-stubs`.

## Package-specific constraints

- The package requires `laravel/framework`, not single `illuminate/*` components: `Data::fromRequest()` uses `Illuminate\Foundation\Http\FormRequest`, and the generators need a full application (application path, base path and its `composer.json`).
- Hydration builds the object with `new $class(...$arguments)` in a `strict_types` file, never `ReflectionClass::newInstanceArgs()`, which calls the constructor without strict types and would coerce scalars.
- The generators extend no `make:*` command of Laravel, and Laravel ships none of the five names (checked on 6.x, 11.x, 12.x and 13.x). A package registered after this one that defines the same name replaces it, as Artisan always does.
- From `11.x` on, the container's `make()` is generic, so `make()` and `tasks()` return its result directly; up to `10.x` they narrow its `mixed` result with `assert()`. The behavior is the same on every line.
- From `10.x` on, `resources/boost` holds the Laravel Boost guideline and the `architecture-development` skill. They are the same on every line from `10.x` and are never export-ignored, because Boost reads them from `vendor/`.
- Readonly Data properties need PHP 8.1: their test is skipped on PHP 8.0.

## Branch notes

Fixes land on the oldest affected line and are ported to every later line and `develop`.

## Documentation

https://pharaonic.dev/packages/laravel/architecture

Keep this file factual and package-specific. General Pharaonic engineering policy belongs in the private engineering repository, not here.
