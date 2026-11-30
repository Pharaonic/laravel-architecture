## Basic Usage

A use case is an Action. It takes typed input, often a Data object, and returns its result.

```php title="app/Data/OrderData.php"
namespace App\Data;

use Pharaonic\Laravel\Architecture\Data;

class OrderData extends Data
{
    public function __construct(
        public int $customerId,
        public string $product,
        public int $quantity = 1,
    ) {}
}
```

```php title="app/Actions/CreateOrderAction.php"
namespace App\Actions;

use App\Data\OrderData;
use App\Models\Order;
use Pharaonic\Laravel\Architecture\Action;

class CreateOrderAction extends Action
{
    public function handle(OrderData $data): Order
    {
        return Order::create([
            'customer_id' => $data->customerId,
            'product' => $data->product,
            'quantity' => $data->quantity,
        ]);
    }
}
```

Call the Action from a controller, a job, a command or a listener. `make()` resolves it through the container, so its constructor dependencies are injected for you.

```php title="app/Http/Controllers/OrderController.php"
public function store(Request $request)
{
    $order = CreateOrderAction::make()->handle(OrderData::fromRequest($request));

    return redirect()->route('orders.show', $order);
}
```

The same Action can be type-hinted, built with `new`, or invoked:

```php
public function store(Request $request, CreateOrderAction $createOrder)
{
    $order = $createOrder(OrderData::fromRequest($request)); // same as ->handle(...)
}
```

### The Five Building Blocks

| Class | Use it for | Exposes |
| --- | --- | --- |
| `Action` | A complete use case, such as creating an order | `make()`, `__invoke()`, `tasks()` |
| `Task` | A small reusable step, such as calculating a total | `make()`, `__invoke()` |
| `Service` | A Business, Integration or Boundary capability | `make()` |
| `Data` | Typed data passed between layers | `fromArray()`, `fromRequest()`, `fromModel()`, `toArray()`, `toJson()`, `with()` |
| `Context` | Mutable state shared during one operation | nothing: it is a marker class |

:::tip Adopt it gradually
Each class works on its own. You can add Actions to an existing application without Tasks, Services or Data, and without moving any code into modules.
:::
