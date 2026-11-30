## Actions

An Action represents one complete use case with a clear business outcome, such as creating an order or cancelling a subscription. It is the entry point your controllers, jobs, Artisan commands and listeners call.

### Defining an Action

Extend `Action` and add a public `handle()` method. The base class declares no `handle()`, so you choose its parameters and return type freely.

```php title="app/Actions/CancelOrderAction.php"
namespace App\Actions;

use App\Models\Order;
use App\Services\Integration\StripeGatewayService;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Architecture\Action;

class CancelOrderAction extends Action
{
    public function __construct(protected StripeGatewayService $stripe) {}

    public function handle(Order $order, string $reason = 'customer'): Order
    {
        DB::transaction(function () use ($order, $reason) {
            $order->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
            $order->items()->update(['reserved' => false]);
        });

        $this->stripe->refund($order->charge_id);

        return $order;
    }
}
```

:::info Transactions are yours to manage
Actions add no automatic transaction. Wrap the database writes that must succeed or fail together in `DB::transaction()` yourself. A rollback never undoes external effects such as a refund or an email, so keep those outside the transaction.
:::

### Creating an Action

`make()` resolves the called class through Laravel's service container, like `app()->make(CancelOrderAction::class, $parameters)`. `StripeGatewayService` is defined in [Services](#services).

```php
use GuzzleHttp\Client;

$action = CancelOrderAction::make();

// Override constructor parameters by name; the rest are still resolved.
$action = CancelOrderAction::make(['stripe' => new StripeGatewayService(new Client(['timeout' => 5]))]);
```

Container bindings are respected: if you bind or mock `CancelOrderAction`, `make()` returns that instance. No singleton or scoped lifetime is imposed. Passing parameters always builds a new instance, as Laravel's container does.

You can also build an Action with `new`, or type-hint it anywhere Laravel injects dependencies.

### Calling an Action

`handle()` and the invokable form run the same code and return the same result.

```php
$action->handle($order, 'fraud');
$action($order, 'fraud');
$action($order, reason: 'fraud');   // named arguments are forwarded
```

A `void` handler returns `null` through `__invoke()`. Exceptions propagate unchanged. Calling an Action that has no `handle()` method throws a `BadMethodCallException`.

:::warning References
`__invoke()` forwards its arguments through a variadic parameter, so a `handle()` that takes a parameter by reference (`&$value`) only receives a copy when invoked. Call `handle()` directly when you need the reference.
:::

### Running Tasks Through a Pipeline

An Action can send a payload through a list of Tasks with the protected `tasks()` method, which uses Laravel's `Illuminate\Pipeline\Pipeline`. See [Task Pipelines](#tasks) for the pipe signature; `OrderContext` and the three Tasks are defined in [Contexts](#contexts).

```php title="app/Actions/PlaceOrderAction.php"
namespace App\Actions;

use App\Contexts\OrderContext;
use App\Models\Order;
use App\Tasks\CalculateTotalTask;
use App\Tasks\CreateOrderTask;
use App\Tasks\ReserveStockTask;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Architecture\Action;

class PlaceOrderAction extends Action
{
    public function handle(OrderContext $context): Order
    {
        return DB::transaction(function () use ($context) {
            return $this->tasks($context, [
                CalculateTotalTask::class,
                ReserveStockTask::class,
                CreateOrderTask::class,
            ])->order;
        });
    }
}
```

### Guidelines

- Keep one use case per Action: creating and cancelling an order are two Actions.
- An Action may call Tasks and Services, query models directly, and call another Action of the same module when it is justified.
- Avoid circular calls between Actions.
