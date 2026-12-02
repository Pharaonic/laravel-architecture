## Architecture (pharaonic/laravel-architecture)

Five abstract classes in `Pharaonic\Laravel\Architecture` structure a Laravel application: `Action` for a complete use case, `Task` for a reusable step, `Service` for a Business, Integration or Boundary capability, `Data` for typed input and output, and `Context` for mutable state shared during one operation. With Boost 2 (Laravel 11+), the `architecture-development` skill adds the full API.

### Conventions

- One use case per Action, called from controllers, jobs, commands and listeners. Give it a public `handle()` with your own parameters and return type; the base classes declare none.
- `Action::make()`, `Task::make()` and `Service::make()` resolve through the container; constructor injection is the way to get dependencies.
- Generate classes with `make:action`, `make:task` (`--pipeline`), `make:service` (`--business`, `--integration`, `--boundary`), `make:data` and `make:context`; `--path` takes any PSR-4 folder.
- Nothing is automatic: no transactions, events, validation or result wrappers. Use `DB::transaction()`, FormRequests and Laravel exceptions yourself.
- Data hydration never coerces types: `'2'` is not an `int`. A missing field without a default throws `InvalidArgumentException`.

### Main features

- Action with a task pipeline: `$this->tasks($payload, [...])` runs Laravel's pipeline; a pipeline Task has `handle(mixed $payload, Closure $next): mixed`.

@verbatim
<code-snippet name="An Action running Tasks on a Context" lang="php">
class PlaceOrderAction extends Action
{
    public function handle(OrderContext $context): Order
    {
        return DB::transaction(fn () => $this->tasks($context, [
            CalculateTotalTask::class,
            ReserveStockTask::class,
            CreateOrderTask::class,
        ])->order);
    }
}

$order = PlaceOrderAction::make()->handle(new OrderContext($request->user(), $items));
</code-snippet>
@endverbatim

- Data objects: constructor-promoted public properties, built with `fromArray()`, `fromRequest()` (validated input of a FormRequest) or `fromModel()`, serialized with `toArray()` and `toJson()`, copied with `with()`.

@verbatim
<code-snippet name="A Data object with attributes" lang="php">
use Pharaonic\Laravel\Architecture\Attributes\DataCollection;
use Pharaonic\Laravel\Architecture\Attributes\Hidden;
use Pharaonic\Laravel\Architecture\Attributes\MapName;
use Pharaonic\Laravel\Architecture\Data;

class OrderData extends Data
{
    public function __construct(
        #[MapName('customer_name')]
        public string $customerName,
        #[DataCollection(OrderItemData::class)]
        public array $items,
        #[Hidden]
        public ?string $internalNote = null,
    ) {}
}

$order = OrderData::fromRequest($request);   // StoreOrderRequest: validated() only
$copy = $order->with(['customerName' => 'Mohamed']);
</code-snippet>
@endverbatim
