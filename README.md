<p align="center"><a href="https://pharaonic.dev/packages/laravel/architecture" target="_blank"><img src="https://raw.githubusercontent.com/Pharaonic/laravel-architecture/develop/docs/cover.webp"></a></p>

<p align="center">
  <a href="https://php.net" target="_blank"><img src="https://img.shields.io/static/v1?label=PHP&message=8.2%20%7C%208.3%20%7C%208.4%20%7C%208.5&color=blue&style=flat-square" alt="PHP Version : 8.2 | 8.3 | 8.4 | 8.5"></a>
  <a href="https://laravel.com" target="_blank"><img src="https://img.shields.io/static/v1?label=Laravel&message=12.x&color=F05340&style=flat-square" alt="Laravel Version : 12.x"></a>
  <img src="https://img.shields.io/static/v1?label=License&message=MIT&color=brightgreen&style=flat-square" alt="License">
  <img src="https://github.com/Pharaonic/laravel-architecture/actions/workflows/build.yml/badge.svg?branch=12.x" alt="Build">
  <br>
  <a href="https://packagist.org/packages/Pharaonic/laravel-architecture" target="_blank"><img src="https://img.shields.io/static/v1?label=Packagist&message=pharaonic/laravel-architecture&color=blue&logo=packagist&logoColor=white" alt="Source"></a>
  <a href="https://packagist.org/packages/pharaonic/laravel-architecture" target="_blank"><img src="https://poser.pugx.org/pharaonic/laravel-architecture/v" alt="Packagist Version"></a>
  <a href="https://packagist.org/packages/pharaonic/laravel-architecture" target="_blank"><img src="https://poser.pugx.org/pharaonic/laravel-architecture/downloads" alt="Packagist Downloads"></a>
  <a href="https://pharaonic.dev/packages/laravel/architecture#ai-ready" target="_blank"><img src="https://img.shields.io/static/v1?label=AI%20Ready&message=Laravel%20Boost&color=8B5CF6&style=flat-square" alt="AI Ready: Laravel Boost"></a>
</p>

<h3 align="center">A lightweight architecture for Laravel applications: Actions, Tasks, Services, Data objects and Contexts, built on native Laravel.</h3>
<br>

## Installation

```bash
composer require pharaonic/laravel-architecture
```

The service provider is registered automatically. There is no configuration.

## Usage

```bash
php artisan make:action CreateOrder
php artisan make:data Order
```

```php
use Illuminate\Foundation\Http\FormRequest;
use Pharaonic\Laravel\Architecture\Action;
use Pharaonic\Laravel\Architecture\Data;

class OrderData extends Data
{
    public function __construct(public string $product, public int $quantity = 1) {}
}

class CreateOrderAction extends Action
{
    public function handle(OrderData $data): Order
    {
        return Order::create(['product' => $data->product, 'quantity' => $data->quantity]);
    }
}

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

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, CreateOrderAction $createOrder)
    {
        $validated = $request->validated();

        $order = $createOrder(OrderData::fromArray([
            'product' => $validated['product'],
            'quantity' => (int) $validated['quantity'], // form input arrives as a string
        ]));

        return redirect()->route('orders.show', $order);
    }
}
```

Data objects never coerce values, so cast form input to the declared types before you build them.

## Documentation

Full documentation: [Laravel Architecture Documentation](https://pharaonic.dev/packages/laravel/architecture).

## Support & Security

See [SUPPORT.md](SUPPORT.md) and [SECURITY.md](SECURITY.md). Contributions are welcome; see [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE](LICENSE).
