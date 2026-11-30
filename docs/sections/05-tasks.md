## Tasks

A Task is a small, focused operation that several use cases can reuse, such as calculating an order total. It is not a complete use case on its own.

### Defining a Task

A Task works like an Action: extend `Task`, add a public `handle()` method, and inject dependencies through the constructor.

```php title="app/Tasks/CalculateSubtotalTask.php"
namespace App\Tasks;

use App\Services\Business\PricingService;
use Pharaonic\Laravel\Architecture\Task;

class CalculateSubtotalTask extends Task
{
    public function __construct(protected PricingService $pricing) {}

    public function handle(array $items): float
    {
        return array_sum(array_map(fn (array $item) => $this->pricing->price($item), $items));
    }
}
```

```php
$items = [['sku' => 'A-1', 'price' => 50.0, 'quantity' => 2]];

$subtotal = CalculateSubtotalTask::make()->handle($items); // 100.0
$subtotal = CalculateSubtotalTask::make()($items);
```

`PricingService` is defined in [Services](#services). `make()`, `__invoke()`, named arguments, `void` handlers and exceptions behave exactly as they do on an [Action](#actions). Tasks have no `tasks()` method.

### Task Pipelines

A Task used in a pipeline is still a regular Task: give its `handle()` the signature Laravel's pipeline expects, take the payload, and pass it on with `$next`. This one works on the `OrderContext` defined in [Contexts](#contexts).

```php title="app/Tasks/CalculateTotalTask.php"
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

`php artisan make:task CalculateTotal --pipeline` writes this shape for you.

An Action runs the pipeline with `$this->tasks($payload, $tasks)`. The behavior is Laravel's own pipeline:

| Pipe | How it runs |
| --- | --- |
| A class name | Resolved through the container, then `handle($payload, $next)` |
| `Class:first,second` | Same, with `'first'` and `'second'` passed after `$next` |
| An object | `handle($payload, $next)` when it has one, otherwise `__invoke($payload, $next)` |
| A closure | `fn ($payload, Closure $next) => ...` |

- Pipes run in the order you list them, and each receives what the previous one passed to `$next`.
- A pipe may change the payload or replace it entirely; the pipeline returns what the last pipe returns.
- A pipe that returns without calling `$next` stops the pipeline: its return value is the result, even `null`.
- An empty list returns the payload unchanged. Exceptions propagate.
- The payload can be anything: a Context, a Data object, a model, an array, a scalar or `null`.

:::tip Pipes do not have to be Tasks
Any class, object or closure Laravel's pipeline accepts works in `tasks()`. Extending `Task` simply gives the class `make()` and an invokable form for use outside a pipeline.
:::

### Guidelines

- Tasks may call other Tasks of the same module, Services, models and the database.
- Tasks should not call Actions.
