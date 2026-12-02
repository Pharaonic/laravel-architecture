## Examples

### 1. Controller, FormRequest, Data and Action

The request validates the input, the controller casts it to the declared types, the Data objects type it, and the Action does the work. A JSON client sends numbers as numbers, so `OrderData::fromRequest($request)` is enough there.

- ===Request

  ```php title="app/Http/Requests/StoreOrderRequest.php"
  namespace App\Http\Requests;

  use Illuminate\Foundation\Http\FormRequest;

  class StoreOrderRequest extends FormRequest
  {
      public function rules()
      {
          return [
              'items' => 'required|array|min:1',
              'items.*.sku' => 'required|string',
              'items.*.quantity' => 'required|integer|min:1',
              'coupon' => 'nullable|string',
          ];
      }
  }
  ```

- ===Item Data

  ```php title="app/Data/OrderItemData.php"
  namespace App\Data;

  use Pharaonic\Laravel\Architecture\Data;

  class OrderItemData extends Data
  {
      public function __construct(
          public string $sku,
          public int $quantity = 1,
      ) {}
  }
  ```

- ===Order Data

  ```php title="app/Data/OrderData.php"
  namespace App\Data;

  use Pharaonic\Laravel\Architecture\Attributes\DataCollection;
  use Pharaonic\Laravel\Architecture\Data;

  class OrderData extends Data
  {
      public function __construct(
          #[DataCollection(OrderItemData::class)]
          public array $items,
          public ?string $coupon = null,
      ) {}
  }
  ```

- ===Action

  ```php title="app/Actions/CreateOrderAction.php"
  namespace App\Actions;

  use App\Data\OrderData;
  use App\Models\Order;
  use Illuminate\Support\Facades\DB;
  use Pharaonic\Laravel\Architecture\Action;

  class CreateOrderAction extends Action
  {
      public function handle(OrderData $data, int $userId): Order
      {
          return DB::transaction(function () use ($data, $userId) {
              $order = Order::create(['user_id' => $userId, 'coupon' => $data->coupon]);

              foreach ($data->items as $item) {
                  $order->items()->create($item->toArray());
              }

              return $order;
          });
      }
  }
  ```

- ===Controller

  ```php title="app/Http/Controllers/OrderController.php"
  namespace App\Http\Controllers;

  use App\Actions\CreateOrderAction;
  use App\Data\OrderData;
  use App\Http\Requests\StoreOrderRequest;

  class OrderController extends Controller
  {
      public function store(StoreOrderRequest $request, CreateOrderAction $createOrder)
      {
          $validated = $request->validated();

          // Form input arrives as strings: cast it to the declared types.
          $data = OrderData::fromArray([
              'items' => array_map(fn (array $item) => [
                  'sku' => $item['sku'],
                  'quantity' => (int) $item['quantity'],
              ], $validated['items']),
              'coupon' => $validated['coupon'] ?? null,
          ]);

          $order = $createOrder($data, $request->user()->id);

          return redirect()->route('orders.show', $order);
      }
  }
  ```

### 2. A Checkout Pipeline With a Coupon Step

Add a step to the order pipeline from [Contexts](#contexts) without touching the other Tasks.

- ===ApplyCouponTask

  ```php title="app/Tasks/ApplyCouponTask.php"
  namespace App\Tasks;

  use App\Contexts\OrderContext;
  use Closure;
  use Pharaonic\Laravel\Architecture\Task;

  class ApplyCouponTask extends Task
  {
      public function handle(mixed $payload, Closure $next, string $code = 'WELCOME10', string $percent = '10'): mixed
      {
          /** @var OrderContext $payload */
          if ($payload->coupon === $code) {
              $payload->total = round($payload->total * (1 - (int) $percent / 100), 2);
          }

          return $next($payload);
      }
  }
  ```

- ===CheckoutAction

  ```php title="app/Actions/CheckoutAction.php"
  namespace App\Actions;

  use App\Contexts\OrderContext;
  use App\Models\Order;
  use App\Tasks\ApplyCouponTask;
  use App\Tasks\CalculateTotalTask;
  use App\Tasks\CreateOrderTask;
  use App\Tasks\ReserveStockTask;
  use Illuminate\Support\Facades\DB;
  use Pharaonic\Laravel\Architecture\Action;

  class CheckoutAction extends Action
  {
      public function handle(OrderContext $context): Order
      {
          return DB::transaction(function () use ($context) {
              return $this->tasks($context, [
                  CalculateTotalTask::class,
                  ApplyCouponTask::class.':SUMMER20,20',
                  ReserveStockTask::class,
                  CreateOrderTask::class,
              ])->order;
          });
      }
  }
  ```

- ===Controller

  ```php title="app/Http/Controllers/CheckoutController.php"
  namespace App\Http\Controllers;

  use App\Actions\CheckoutAction;
  use App\Contexts\OrderContext;
  use Illuminate\Http\Request;

  class CheckoutController extends Controller
  {
      public function store(Request $request, CheckoutAction $checkout)
      {
          $context = new OrderContext($request->user(), $request->validate([
              'items' => 'required|array|min:1',
              'items.*.sku' => 'required|string',
              'items.*.price' => 'required|numeric',
              'items.*.quantity' => 'required|integer|min:1',
          ])['items']);
          $context->coupon = $request->input('coupon');

          return redirect()->route('orders.show', $checkout($context));
      }
  }
  ```

The `:SUMMER20,20` suffix passes `'SUMMER20'` and `'20'` to the Task after `$next`, as Laravel's pipeline does for middleware parameters.

### 3. An Action From a Queued Job

Jobs stay thin: they hold the input and call the Action.

- ===SendInvoiceAction

  ```php title="app/Actions/SendInvoiceAction.php"
  namespace App\Actions;

  use App\Models\Order;
  use Illuminate\Support\Facades\Mail;
  use Pharaonic\Laravel\Architecture\Action;

  class SendInvoiceAction extends Action
  {
      public function handle(Order $order): void
      {
          Mail::raw("Your order #{$order->id} totals {$order->total}.", function ($message) use ($order) {
              $message->to($order->user->email)->subject("Invoice #{$order->id}");
          });

          $order->update(['invoiced_at' => now()]);
      }
  }
  ```

- ===Job

  ```php title="app/Jobs/SendInvoice.php"
  namespace App\Jobs;

  use App\Actions\SendInvoiceAction;
  use App\Models\Order;
  use Illuminate\Bus\Queueable;
  use Illuminate\Contracts\Queue\ShouldQueue;
  use Illuminate\Queue\SerializesModels;

  class SendInvoice implements ShouldQueue
  {
      use Queueable, SerializesModels;

      public function __construct(public Order $order) {}

      public function handle(SendInvoiceAction $sendInvoice)
      {
          $sendInvoice($this->order);
      }
  }
  ```

The same Action works from a console command or a listener; nothing in it depends on where it is called from.

### 4. A Boundary Service in Front of a Module

Other modules reach billing through `BillingService` only. Behind it, an Action uses the `StripeGatewayService` integration from [Services](#services).

- ===Boundary Service

  ```php title="modules/Billing/Services/BillingService.php"
  namespace Modules\Billing\Services;

  use Modules\Billing\Actions\ChargeCustomerAction;
  use Pharaonic\Laravel\Architecture\Service;

  class BillingService extends Service
  {
      public function __construct(protected ChargeCustomerAction $charge) {}

      public function charge(int $userId, int $amountInCents): string
      {
          return $this->charge->handle($userId, $amountInCents);
      }
  }
  ```

- ===Action

  ```php title="modules/Billing/Actions/ChargeCustomerAction.php"
  namespace Modules\Billing\Actions;

  use App\Services\Integration\StripeGatewayService;
  use App\Models\User;
  use Pharaonic\Laravel\Architecture\Action;

  class ChargeCustomerAction extends Action
  {
      public function __construct(protected StripeGatewayService $stripe) {}

      public function handle(int $userId, int $amountInCents): string
      {
          $user = User::findOrFail($userId);

          return $this->stripe->charge($user->stripe_id, $amountInCents);
      }
  }
  ```

```bash title="Terminal" no-line-numbers
php artisan make:service Billing --boundary --path=modules/Billing/Services
php artisan make:action ChargeCustomer --path=modules/Billing/Actions
```

Both commands need `"Modules\\": "modules/"` in the `autoload.psr-4` section of `composer.json`.

### 5. Testing With Laravel's Mocks

`make()` and constructor injection both resolve through the container, so Laravel's usual mocking works without a package-specific API. This test charges a customer through the boundary from example 4 without calling Stripe.

```php title="tests/Feature/BillingTest.php"
namespace Tests\Feature;

use App\Services\Integration\StripeGatewayService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Billing\Services\BillingService;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_charges_the_customer_through_stripe()
    {
        $user = User::factory()->create(['stripe_id' => 'cus_123']);

        $this->mock(StripeGatewayService::class, function ($mock) {
            $mock->shouldReceive('charge')->once()->with('cus_123', 5000)->andReturn('ch_123');
        });

        $this->assertSame('ch_123', BillingService::make()->charge($user->id, 5000));
    }
}
```
