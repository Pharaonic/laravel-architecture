---
name: architecture-development
description: Writes and uses Actions, Tasks, Services, Data objects and Contexts from pharaonic/laravel-architecture, their task pipelines, Data attributes and make:* generators. Use when creating or changing a use case, a reusable step, a service, a DTO or shared execution state in a Laravel application that has this package installed.
---

# Architecture Development

## When to use this skill

Use this skill when you add or change an Action, Task, Service, Data or Context class, run one of the package's generators, build a Data object from a request, an array or a model, or send a payload through Tasks.

## Setup

```bash
composer require pharaonic/laravel-architecture
```

The service provider is auto-discovered. There is no configuration file. Every class is in `Pharaonic\Laravel\Architecture`.

## Choosing a component

| Need | Class | Default folder |
| --- | --- | --- |
| A complete use case (create an order, cancel a subscription) | `Action` | `app/Actions` |
| A small step several use cases reuse (calculate a total) | `Task` | `app/Tasks` |
| A Business capability, an external system, or a module's public interface | `Service` | `app/Services/Business`, `Integration`, `Boundary` |
| Typed data passed between layers | `Data` | `app/Data` |
| Mutable state for one operation, shared by Tasks | `Context` | `app/Contexts` |

Recommended direct dependencies: Actions may use Tasks and Business services of their module, any Integration or Boundary service, and models. Tasks may use Tasks of their module, Services and models, but not Actions. Business services may use Integration and Boundary services and models, not Actions, Tasks or other Business services. Integration services stay independent. Other modules are reached through their Boundary service. These are conventions; nothing enforces them.

## Actions and Tasks

Extend the class and add a public `handle()` with any parameters and return type. Inject dependencies through the constructor.

```php
namespace App\Actions;

use App\Data\OrderData;
use App\Models\Order;
use App\Services\Integration\StripeGatewayService;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Architecture\Action;

class CreateOrderAction extends Action
{
    public function __construct(protected StripeGatewayService $stripe) {}

    public function handle(OrderData $data, int $userId): Order
    {
        $order = DB::transaction(fn () => Order::create(['user_id' => $userId, 'total' => $data->total]));

        $this->stripe->charge($order->user->stripe_id, (int) ($data->total * 100));

        return $order;
    }
}
```

- `CreateOrderAction::make()` resolves the class through the container. `make(['stripe' => $fake])` overrides constructor parameters by name. Container bindings and `$this->mock()` are respected. Passing parameters always builds a new instance.
- `$action->handle(...)` and `$action(...)` run the same code; `__invoke()` forwards positional and named arguments and returns `null` for a `void` handler.
- `new CreateOrderAction(...)` and type-hinting the class in a controller method also work.
- Invoking an Action or Task without `handle()` throws `BadMethodCallException`.
- `Task` has the same `make()` and `__invoke()`. `Service` has only `make()`: define any public methods; it is not invokable.

### Pipelines

Inside an Action, `$this->tasks($payload, $pipes)` sends the payload through Laravel's `Illuminate\Pipeline\Pipeline` and returns the result.

```php
namespace App\Tasks;

use App\Contexts\OrderContext;
use Closure;
use Pharaonic\Laravel\Architecture\Task;

class CalculateTotalTask extends Task
{
    public function handle(mixed $payload, Closure $next): mixed
    {
        /** @var OrderContext $payload */
        $payload->total = collect($payload->items)->sum(fn ($item) => $item['price'] * $item['quantity']);

        return $next($payload);
    }
}
```

- Pipes may be class names (resolved through the container), `Class:first,second` strings (the values are passed after `$next`), objects with `handle()` or `__invoke()`, or closures. They do not have to extend `Task`.
- Pipes run in order. A pipe that returns without calling `$next` stops the pipeline and its return value is the result, even `null`. An empty list returns the payload. Exceptions propagate.
- `php artisan make:task CalculateTotal --pipeline` writes the pipeline signature.

## Contexts

`Context` is an empty abstract class. Declare typed public properties and a constructor; build it with `new`, one per operation.

```php
class OrderContext extends Context
{
    public float $total = 0;
    public ?Order $order = null;

    public function __construct(public User $user, public array $items = []) {}
}
```

It has no `make()`, no hydration or serialization and no container binding.

## Data objects

Declare fields as constructor-promoted public properties.

```php
namespace App\Data;

use Pharaonic\Laravel\Architecture\Data;

class UserData extends Data
{
    public function __construct(
        public string $name,
        public string $email,
        public bool $active = true,
    ) {}
}
```

| Method | Behavior |
| --- | --- |
| `UserData::fromArray(array $data)` | Builds through the constructor by parameter name (or `MapName`). Extra keys ignored; key order irrelevant |
| `UserData::fromRequest(Request $request)` | `validated()` of a FormRequest, `all()` of any other request (not validated), then `fromArray()` |
| `UserData::fromModel(Model $model)` | `fromArray($model->toArray())`: Eloquent casts, appends, hidden/visible and loaded relations apply |
| `$data->toArray()` | Initialized public properties by external name, without `Hidden` fields, nested Data, arrays and collections converted |
| `$data->toJson($options)` | `json_encode` of `toArray()` with your options; throws `JsonException` on failure |
| `$data->jsonSerialize()` | Same as `toArray()` |
| `$data->with(array $attributes)` | New instance with fields replaced by PHP name; the original is unchanged |

Hydration rules:

- A missing parameter with a default uses the default; without a default it throws `InvalidArgumentException`, even when nullable.
- Values are never coerced: a wrong type throws `TypeError` (`int` still widens to `float`). `null` only fits nullable types.
- A parameter typed with a concrete Data class is built from an array, or accepts an instance. Union types are not guessed.

### Attributes

All in `Pharaonic\Laravel\Architecture\Attributes`, placed on promoted constructor parameters:

- `#[MapName('first_name')]`: external name for input and output. `with()` still uses the PHP name. Duplicate or conflicting names throw `LogicException`.
- `#[Hidden]`: left out of `toArray()`, `toJson()` and `jsonSerialize()`, including nested; still readable and copied by `with()`. Not a security boundary.
- `#[DataCollection(OrderItemData::class)]`: on an `array` or `Illuminate\Support\Collection` property, builds each element from an array or keeps an instance; keys preserved. Other elements throw `TypeError`; a non-Data class or other property type throws `LogicException`.

## Generators

```bash
php artisan make:action CreateOrder                      # app/Actions/CreateOrderAction.php
php artisan make:action Orders/CreateOrder               # app/Actions/Orders/CreateOrderAction.php
php artisan make:task CalculateTotal --pipeline
php artisan make:service Stripe --integration            # app/Services/Integration/StripeService.php
php artisan make:data Order
php artisan make:context Order
php artisan make:action CreateOrder --path=modules/Orders/Actions --force
```

- The suffix is added unless the name already ends with it. A bare suffix (`Action`) is refused.
- The namespace comes from the `autoload.psr-4` mapping of `composer.json` that contains the folder; an unmapped or ambiguous folder is refused.
- An existing file is kept unless `--force` is passed. `--business`, `--integration` and `--boundary` are mutually exclusive.
- Generated classes start with `declare(strict_types=1);`.
- `php artisan vendor:publish --tag=architecture-stubs` copies the stubs to `stubs/architecture` for customization.

## Pitfalls

- Do not expect automatic transactions, logging or events from an Action: write `DB::transaction()` yourself, and keep external calls outside the transaction.
- `fromRequest()` on a plain `Request` does not validate. Use a FormRequest, or `fromArray($request->validate([...]))`.
- Form input arrives as strings, and Data never coerces: `'2'` does not fit an `int`. Cast validated values before building, `OrderData::fromArray(['quantity' => (int) $validated['quantity']])`; `fromRequest()` suits JSON input and string fields.
- Do not use `Data` for execution state, or `Context` for transfer data.
- `with()` rejects unknown keys and `MapName` names; pass PHP property names.
- Readonly Data properties are supported; `with()` rebuilds through the constructor.
- A Data object that contains itself throws `LogicException` when serialized.

## Testing

`make()` resolves through the container, so Laravel's tools work unchanged:

```php
$this->mock(StripeGatewayService::class, function ($mock) {
    $mock->shouldReceive('charge')->once()->andReturn('ch_123');
});

$order = CreateOrderAction::make()->handle(OrderData::fromArray(['total' => 50.0]), $user->id);
```

Test Tasks directly by calling `handle()`, or a pipeline Task with a closure as `$next`: `$task->handle($context, fn ($payload) => $payload)`. Build Data objects in tests with `fromArray()`.
