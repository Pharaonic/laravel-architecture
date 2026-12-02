## Generators

Five Artisan commands write a new class from a stub.

| Command | Default folder | Suffix | Class |
| --- | --- | --- | --- |
| `make:action` | `app/Actions` | `Action` | extends `Action`, with an empty `handle(): void` |
| `make:task` | `app/Tasks` | `Task` | extends `Task`, with an empty `handle(): void` |
| `make:task --pipeline` | `app/Tasks` | `Task` | extends `Task`, with `handle(mixed $payload, Closure $next): mixed` |
| `make:service` | `app/Services/Business` | `Service` | extends `Service`, empty body |
| `make:data` | `app/Data` | `Data` | extends `Data`, with an empty constructor |
| `make:context` | `app/Contexts` | `Context` | extends `Context`, empty body |

Every generated class starts with `declare(strict_types=1);`, so the values it passes and receives are never coerced, like the Data hydration itself.

### Names

```bash title="Terminal" no-line-numbers
php artisan make:action CreateOrder              # app/Actions/CreateOrderAction.php
php artisan make:action CreateOrderAction        # the same file: the suffix is not doubled
php artisan make:action Orders/CreateOrder       # app/Actions/Orders/CreateOrderAction.php
php artisan make:task CalculateTotal --pipeline
```

The suffix is added only when the name does not already end with it (case-sensitive). Every segment must be a valid PHP class name. A name that is only the suffix, such as `Action`, is refused because the class would clash with its base class.

### Service Categories

```bash title="Terminal" no-line-numbers
php artisan make:service Pricing                 # app/Services/Business
php artisan make:service Pricing --business      # app/Services/Business
php artisan make:service Stripe --integration    # app/Services/Integration
php artisan make:service Orders --boundary       # app/Services/Boundary
```

`--business`, `--integration` and `--boundary` are mutually exclusive.

### Custom Paths

`--path` writes into another folder, relative to the project root or absolute. It overrides the default folder, including a service category's.

```bash title="Terminal" no-line-numbers
php artisan make:action CreateOrder --path=modules/Orders/Actions
php artisan make:service Orders --boundary --path=modules/Orders/Services
```

The namespace always comes from the `autoload.psr-4` section of your `composer.json`: the longest mapped folder that contains the destination, plus the remaining folders. Nothing assumes `App`, so an application mapped as `"Acme\\": "app/"` gets `Acme\Actions`.

```json title="composer.json"
"autoload": {
    "psr-4": {
        "App\\": "app/",
        "Modules\\": "modules/"
    }
}
```

With this mapping, `--path=modules/Orders/Actions` gives `Modules\Orders\Actions\CreateOrderAction`. The command refuses, and writes nothing, when no mapping contains the folder, when two prefixes map the same folder, or when a folder name is not a valid namespace segment such as `my-orders`. Run `composer dump-autoload` after adding a mapping.

### Overwriting

An existing file is never replaced unless you pass `--force`.

```bash title="Terminal" no-line-numbers
php artisan make:data Order --force
```

### Customizing the Stubs

Publish the stubs to change what every generated class looks like:

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=architecture-stubs
```

The files are copied to `stubs/architecture`: `action.stub`, `task.stub`, `task.pipeline.stub`, `service.stub`, `data.stub` and `context.stub`. Each one uses the `{{ namespace }}` and `{{ class }}` tokens, and the package's stubs start with `declare(strict_types=1);`. A stub you delete falls back to the package's version. The `pharaonic`, `laravel-architecture` and `pharaonic-stubs` tags publish the same files.

:::info Command names
Laravel itself has no `make:action`, `make:task`, `make:service`, `make:data` or `make:context`. If another package registers one of these names after this package, Artisan uses the one registered last.
:::

Every command exits with `0` when the file is written and `1` when it refuses.
