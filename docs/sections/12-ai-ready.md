## AI Ready

Architecture is AI ready. It ships [Laravel Boost](https://laravel.com/docs/boost) resources, so the coding agent in your application (Claude Code, Cursor, Codex, Copilot, Gemini CLI, Junie…) knows how to write Actions, Tasks, Services, Data objects and Contexts with it.

### Install

With Laravel Boost in your application, run:

```bash title="Terminal" no-line-numbers
php artisan boost:install
```

Boost finds the package's resources in `vendor/` and lists `pharaonic/laravel-architecture` among the third-party guidelines and skills; select it to add them for the agents you choose. With `--no-interaction`, Boost installs only the packages already listed under `packages` in your `boost.json`, and adds skills only when `boost.json` already lists skills or you pass `--skills`. After updating the package, refresh them with:

```bash title="Terminal" no-line-numbers
php artisan boost:update
```

### Boost on Laravel 11

Boost needs Laravel 11.45.3 or later. There Composer installs Boost 2, which adds both the guideline and the `architecture-development` skill. If your application stays on Boost 1 (1.3 or later), it installs the guideline only: Boost 1 has no package skills.

### What the Agent Learns

| Resource | Loaded | Covers |
| --- | --- | --- |
| Guideline (`resources/boost/guidelines/core.blade.php`) | In every session | The five classes, `make()` and `handle()`, task pipelines, Data objects and their attributes, the generators, and what the package never does for you |
| Skill `architecture-development` (Boost 2) | When the agent writes or changes a use case, step, service, DTO or context | Choosing a component, the dependency guidelines, every public method, hydration rules, attributes, generator options, pitfalls and testing |

:::tip Keep Them Current
Add `@php artisan boost:update --ansi` to your Composer `post-update-cmd` scripts so the agent always matches the installed release.
:::
