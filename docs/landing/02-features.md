---
view: components.packages.features
variant: compact
badge: Key Features
title: Everything a clean Laravel codebase needs
subtitle: Five base classes and five generators, with no configuration and nothing running behind your back.
items:
  - icon: bolt
    title: Actions and Tasks
    text: One class per use case or step, with `make()`, constructor injection and an invokable `handle()`.
  - icon: arrow-long-right
    title: Task Pipelines
    text: "`$this->tasks($payload, [...])` runs Laravel's own pipeline: classes, parameters and closures."
  - icon: grid
    title: Service Categories
    text: Business, Integration and Boundary services share one `Service` class and differ only by convention.
  - icon: document
    title: Typed Data Objects
    text: "`fromArray()`, `fromRequest()` and `fromModel()` hydrate through the constructor with strict types."
  - icon: code-brackets
    title: Mapping and Collections
    text: "`#[MapName]`, `#[Hidden]` and `#[DataCollection]` shape input, output and nested lists."
  - icon: terminal
    title: Generators
    text: "`make:action`, `make:task --pipeline`, `make:service --integration` and more, with custom PSR-4 paths."
---
