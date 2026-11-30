## Installation

Install the package with Composer; the service provider registers itself. There is no configuration file to publish.

### Requirements

- PHP >= 8.0
- Laravel >= 9.33

### Composer Installation

```bash title="Terminal" no-line-numbers
composer require pharaonic/laravel-architecture
```

### Create Your First Action

```bash title="Terminal" no-line-numbers
php artisan make:action CreateOrder
```

The command writes `app/Actions/CreateOrderAction.php`, with the namespace your `composer.json` maps to `app/`.

### Publish the Stubs (optional)

Publish the generator stubs when you want every generated class to start from your own template.

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=architecture-stubs
```

The stubs are copied to `stubs/architecture`. See [Generators](#generators) for the details.

:::success Installation Complete
You're all set! Extend `Pharaonic\Laravel\Architecture\Action`, `Task`, `Service`, `Data` or `Context` in your own classes, or let the generators write them for you.
:::
