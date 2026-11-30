:::badges
- Laravel Package {color=blue}
- {release.label} {color=green}
- {package.license} License {color=purple}
- AI Ready {color=violet}
:::

# Architecture

Architecture gives a Laravel application five small building blocks: Actions for use cases, Tasks for reusable steps, Services for business, integration and module-boundary capabilities, Data objects for typed input and output, and Contexts for state shared during one operation. Each one is a plain abstract class built on what Laravel already ships: the service container, the pipeline, FormRequest validation and Eloquent serialization. Nothing intercepts your calls, wraps your results or enforces rules at runtime.

:::success AI Ready
Architecture ships Laravel Boost resources: a guideline loaded in every session and an architecture-development skill loaded when your agent writes a use case, step, service, DTO or context. Run `php artisan boost:install` and Claude Code, Cursor, Codex, Copilot or Gemini CLI use the package correctly. See [AI Ready](#ai-ready).
:::

:::features
### Actions and Tasks {icon="bolt"}
One class per use case or step, resolved through the container and callable directly or as an invokable.

### Task Pipelines {icon="arrow-long-right"}
An Action sends a payload through Tasks with Laravel's own pipeline: closures, classes and parameters included.

### Three Service Categories {icon="grid"}
Business, Integration and Boundary services share one base class; the category is a convention, not a type.

### Typed Data Objects {icon="document"}
Hydrated from arrays, requests and models with strict types, plus MapName, Hidden and DataCollection attributes.

### Generators {icon="terminal"}
make:action, make:task, make:service, make:data and make:context, with nested names and custom paths.

### AI Ready {icon="bot"}
Laravel Boost guideline and skill, so boost:install teaches your coding agent the whole package.
:::

:::info Quick Tip
Start with one Action per use case and call it from your controller. Add Tasks, Services and a Context only when the use case grows enough to need them.
:::
