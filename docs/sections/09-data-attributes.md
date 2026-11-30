## Data Attributes

Three attributes, in `Pharaonic\Laravel\Architecture\Attributes`, adjust how a Data object is hydrated and serialized. Put them on promoted constructor parameters, or on a property and its constructor parameter.

### MapName

`MapName` gives a field a different external name, used both to read input and to write output.

```php title="app/Data/CustomerData.php"
use Pharaonic\Laravel\Architecture\Attributes\MapName;
use Pharaonic\Laravel\Architecture\Data;

class CustomerData extends Data
{
    public function __construct(
        #[MapName('first_name')]
        public string $firstName,
    ) {}
}

$customer = CustomerData::fromArray(['first_name' => 'Ahmed']);

$customer->firstName; // "Ahmed"
$customer->toArray(); // ['first_name' => 'Ahmed']
```

- There is no automatic case conversion: fields without `MapName` keep their PHP name.
- Input is read by the external name only; `['firstName' => ...]` does not match.
- `with()` uses PHP names: `$customer->with(['firstName' => 'Mohamed'])`.
- Two fields mapped to the same name, or different names declared on a property and its parameter, throw a `LogicException`.

### Hidden

`Hidden` leaves a field out of `toArray()`, `toJson()` and `jsonSerialize()`, including when the object is nested inside another one.

```php
use Pharaonic\Laravel\Architecture\Attributes\Hidden;

class AccountData extends Data
{
    public function __construct(
        public string $email,
        #[Hidden]
        public string $apiToken,
    ) {}
}

$account->apiToken;  // still readable
$account->toArray(); // ['email' => '...']
```

`Hidden` does not affect hydration, property access or `with()`.

:::warning Not a security boundary
`Hidden` only changes serialization. It does not encrypt the value or stop code, `var_dump()` or logs from reading it.
:::

### DataCollection

`DataCollection` names the Data class of each element of an `array` or `Illuminate\Support\Collection` field.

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

```php title="app/Data/OrderData.php"
use Illuminate\Support\Collection;
use Pharaonic\Laravel\Architecture\Attributes\DataCollection;
use Pharaonic\Laravel\Architecture\Data;

class OrderData extends Data
{
    public function __construct(
        #[DataCollection(OrderItemData::class)]
        public array $items,
        #[DataCollection(OrderItemData::class)]
        public ?Collection $gifts = null,
    ) {}
}

$order = OrderData::fromArray([
    'items' => [
        ['sku' => 'A-1', 'quantity' => 2],
        ['sku' => 'B-7'],
    ],
]);

$order->items[0]; // OrderItemData
```

- Each element is built from an array with `fromArray()`, or kept when it is already an instance of the class.
- The field gets the type it declares: an `array`, or a new `Collection`. Either one is accepted as input.
- Keys are preserved, and an empty list is valid. A nullable field accepts `null`.
- Any other element, such as a string or another Data class, throws a `TypeError` that names the field and key.
- `toArray()` converts every element back to an array, keeping the keys.

A `DataCollection` that names a class that is not a concrete Data class, or that sits on a field whose type is not `array` or `Collection`, throws a `LogicException` the first time the class is used. There is no inference from PHPDoc: declare the attribute whenever a list holds Data objects.
