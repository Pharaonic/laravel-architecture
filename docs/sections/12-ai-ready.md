## AI Ready

Architecture is AI ready. It ships [Laravel Boost](https://laravel.com/docs/boost) resources, so the coding agent in your application (Claude Code, Cursor, Codex, Copilot, Gemini CLI, Junie…) knows how to write Actions, Tasks, Services, Data objects and Contexts with it.

### Install

With Laravel Boost in your application, run:

```bash title="Terminal" no-line-numbers
php artisan boost:install
```

Boost finds the package's resources in `vendor/` and lists `pharaonic/laravel-architecture` among the third-party guidelines; select it to add it for the agents you choose. With `--no-interaction`, Boost installs only the packages already listed under `guidelines` in your `boost.json`. After updating the package, refresh them with:

```bash title="Terminal" no-line-numbers
php artisan boost:update
```

### Boost on Laravel 10

Laravel 10 runs Boost 1.8, which needs Laravel 10.49 or later and PHP 8.1 or later. Boost 1.8 installs the guideline only: it has no package skills. The `architecture-development` skill ships with the package for Boost 2, which needs Laravel 11.45.3 or later, so it is used once you move to the `11.x` line or later.

### What the Agent Learns

| Resource | Loaded | Covers |
| --- | --- | --- |
| Guideline (`resources/boost/guidelines/core.blade.php`) | In every session | The five classes, `make()` and `handle()`, task pipelines, Data objects and their attributes, the generators, and what the package never does for you |
| Skill `architecture-development` (Boost 2, Laravel 11+) | When the agent writes or changes a use case, step, service, DTO or context | Choosing a component, the dependency guidelines, every public method, hydration rules, attributes, generator options, pitfalls and testing |

:::tip Keep Them Current
Add `@php artisan boost:update --ansi` to your Composer `post-update-cmd` scripts so the agent always matches the installed release.
:::
