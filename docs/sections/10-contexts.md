## Contexts

A Context holds mutable state for one operation and is passed explicitly between the components that share it, typically the Tasks of a pipeline.

```php title="app/Contexts/OrderContext.php"
namespace App\Contexts;

use App\Models\Order;
use App\Models\User;
use Pharaonic\Laravel\Architecture\Context;

class OrderContext extends Context
{
    public float $total = 0;
    public ?string $coupon = null;
    public ?Order $order = null;

    /**
     * @param  array<int, array{sku: string, price: float, quantity: int}>  $items
     */
    public function __construct(public User $user, public array $items = []) {}
}
```

### Sharing It Through a Pipeline

Each pipeline Task reads what the previous ones wrote and adds its own part.

- ===CalculateTotalTask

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

- ===ReserveStockTask

  ```php title="app/Tasks/ReserveStockTask.php"
  namespace App\Tasks;

  use App\Contexts\OrderContext;
  use App\Models\Product;
  use Closure;
  use Pharaonic\Laravel\Architecture\Task;
  use RuntimeException;

  class ReserveStockTask extends Task
  {
      public function handle(mixed $payload, Closure $next): mixed
      {
          /** @var OrderContext $payload */
          foreach ($payload->items as $item) {
              $reserved = Product::where('sku', $item['sku'])
                  ->where('stock', '>=', $item['quantity'])
                  ->decrement('stock', $item['quantity']);

              if ($reserved === 0) {
                  throw new RuntimeException("{$item['sku']} is out of stock.");
              }
          }

          return $next($payload);
      }
  }
  ```

- ===CreateOrderTask

  ```php title="app/Tasks/CreateOrderTask.php"
  namespace App\Tasks;

  use App\Contexts\OrderContext;
  use App\Models\Order;
  use Closure;
  use Pharaonic\Laravel\Architecture\Task;

  class CreateOrderTask extends Task
  {
      public function handle(mixed $payload, Closure $next): mixed
      {
          /** @var OrderContext $payload */
          $payload->order = Order::create([
              'user_id' => $payload->user->id,
              'total' => $payload->total,
              'coupon' => $payload->coupon,
          ]);

          $payload->order->items()->createMany($payload->items);

          return $next($payload);
      }
  }
  ```

The [PlaceOrderAction](#actions) runs them in order inside a transaction:

```php
$context = new OrderContext($request->user(), $request->input('items'));

$order = PlaceOrderAction::make()->handle($context);

$context->total; // set by CalculateTotalTask
$context->order; // set by CreateOrderTask, the same Order returned
```

### What a Context Is Not

`Context` is an empty abstract class. It is not a Data object, and it intentionally offers nothing more:

- no `make()`: create it with `new` and your own constructor;
- no hydration, serialization, magic accessors or key-value storage: declare typed properties;
- no container binding and no automatic propagation: pass it where it is needed.

:::tip One context per operation
Create a new Context for every independent operation. Sharing one instance across requests or queued jobs turns it into global state.
:::
