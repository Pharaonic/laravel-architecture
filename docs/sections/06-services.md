## Services

A Service groups a capability behind ordinary public methods. Every service extends the same `Service` class, which only adds `make()`.

```php title="app/Services/Business/PricingService.php"
namespace App\Services\Business;

use Pharaonic\Laravel\Architecture\Service;

class PricingService extends Service
{
    public function price(array $item): float
    {
        return $item['price'] * $item['quantity'];
    }

    public function withTax(float $amount, float $rate): float
    {
        return round($amount * (1 + $rate), 2);
    }
}
```

```php
$pricing = PricingService::make();
$pricing->withTax($pricing->price(['price' => 50.0, 'quantity' => 2]), 0.14); // 114.0
```

An Integration service wraps one external system. This one talks to Stripe's HTTP API with Guzzle, which Laravel 12 applications install by default.

```php title="app/Services/Integration/StripeGatewayService.php"
namespace App\Services\Integration;

use GuzzleHttp\Client;
use Pharaonic\Laravel\Architecture\Service;

class StripeGatewayService extends Service
{
    public function __construct(protected Client $http) {}

    public function charge(string $customerId, int $amountInCents): string
    {
        return $this->send('charges', [
            'customer' => $customerId,
            'amount' => $amountInCents,
            'currency' => 'usd',
        ]);
    }

    public function refund(string $chargeId): string
    {
        return $this->send('refunds', ['charge' => $chargeId]);
    }

    private function send(string $endpoint, array $parameters): string
    {
        $response = $this->http->post('https://api.stripe.com/v1/'.$endpoint, [
            'auth' => [config('services.stripe.secret'), ''],
            'form_params' => $parameters,
        ]);

        return json_decode((string) $response->getBody(), true)['id'];
    }
}
```

A Service has no `handle()` and is not invokable. Define as many public methods as the capability needs, with any signatures. Statelessness is recommended but not required.

### Categories

There are three categories of Service. They are a convention for responsibilities and folders; all of them extend the same class, and nothing checks the category at runtime.

| Category | Responsibility | Default folder |
| --- | --- | --- |
| Business | Cohesive internal business capabilities: reads, writes and business rules, without orchestrating a whole use case | `app/Services/Business` |
| Integration | Talking to external APIs, SDKs and systems: communication, authentication, data transformation, integration errors | `app/Services/Integration` |
| Boundary | The thin public interface of a module, which other modules call instead of its internal classes | `app/Services/Boundary` |

```bash title="Terminal" no-line-numbers
php artisan make:service Pricing # Business (the default)
php artisan make:service Stripe --integration
php artisan make:service Orders --boundary
```

### Guidelines

- **Business** services may use Integration and Boundary services and the database. They should not call Actions, Tasks or other Business services.
- **Integration** services should stay independent of Actions, Tasks and other Services. They may store integration state, such as access tokens, in the database.
- **Boundary** services may delegate to the Actions, Tasks and Business services their own module owns, or do simple local work. Avoid calling other Boundary or Integration services from them.
