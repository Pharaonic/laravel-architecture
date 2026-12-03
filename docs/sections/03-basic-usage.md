## Basic Usage

A use case is an Action. It takes typed input, often a Data object, and returns its result.

```php title="app/Data/OrderData.php"
namespace App\Data;

use Pharaonic\Laravel\Architecture\Data;

class OrderData extends Data
{
    public function __construct(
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
            'product' => $data->product,
            'quantity' => $data->quantity,
        ]);
    }
}
```

Validate the input at the entry point, usually with a FormRequest:

```php title="app/Http/Requests/StoreOrderRequest.php"
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function rules()
    {
        return [
            'product' => 'required|string',
            'quantity' => 'required|integer|min:1',
        ];
    }
}
```

Call the Action from a controller, a job, a command or a listener. `make()` resolves it through the container, so its constructor dependencies are injected for you.

```php title="app/Http/Controllers/OrderController.php"
namespace App\Http\Controllers;

use App\Actions\CreateOrderAction;
use App\Data\OrderData;
use App\Http\Requests\StoreOrderRequest;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request)
    {
        $validated = $request->validated();

        $data = OrderData::fromArray([
            'product' => $validated['product'],
            'quantity' => (int) $validated['quantity'], // form input arrives as a string
        ]);

        $order = CreateOrderAction::make()->handle($data);

        return redirect()->route('orders.show', $order);
    }
}
```

:::warning No coercion
A Data object never converts values: the string `"2"` from a form does not fit an `int` parameter and throws a `TypeError`. Validate first, then cast form input to the declared types. A JSON request already sends `2` as an integer, so `OrderData::fromRequest($request)` works there as is.
:::

The same Action can be type-hinted, built with `new`, or invoked. With `$data` built as above:

```php
public function store(StoreOrderRequest $request, CreateOrderAction $createOrder)
{
    // ... $data as above

    $order = $createOrder($data); // same as $createOrder->handle($data)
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
