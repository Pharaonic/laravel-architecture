## Data Objects

A Data object carries structured, typed data between layers. Declare its fields as constructor-promoted public properties; immutable objects are recommended but not required.

```php title="app/Data/UserData.php"
namespace App\Data;

use Pharaonic\Laravel\Architecture\Data;

class UserData extends Data
{
    public function __construct(
        public string $name,
        public string $email,
        public bool $active = true,
    ) {}
}
```

Keep business logic and execution state out of Data objects: they describe values, and a [Context](#contexts) holds state.

### From an Array

`fromArray()` builds the object through its constructor, matching array keys to constructor parameter names. Key order does not matter.

```php
$user = UserData::fromArray([
    'email' => 'user@example.com',
    'name' => 'Ahmed',
    'role' => 'admin',          // ignored: not a constructor parameter
]);

$user->active; // true (the constructor default)
```

| Input | Result |
| --- | --- |
| Extra keys | Ignored |
| A missing parameter that has a default | The default is used |
| A missing parameter without a default | `InvalidArgumentException`, even when its type is nullable |
| `null` | Accepted only when the type allows `null` |
| A value of the wrong type | `TypeError`: values are never coerced, so `'2'` is not an `int` (an `int` still widens to `float`, as in PHP) |

The constructor always runs, and no dynamic properties are created. There is no validation engine: validate input before building the object, for example with a FormRequest.

### From a Request

`fromRequest()` uses `validated()` when the request is a FormRequest, and `all()` for any other request.

- ===Request

  ```php title="app/Http/Requests/StoreUserRequest.php"
  namespace App\Http\Requests;

  use Illuminate\Foundation\Http\FormRequest;

  class StoreUserRequest extends FormRequest
  {
      public function rules()
      {
          return [
              'name' => 'required|string|max:255',
              'email' => 'required|email',
          ];
      }
  }
  ```

- ===Controller

  ```php title="app/Http/Controllers/UserController.php"
  namespace App\Http\Controllers;

  use App\Data\UserData;
  use App\Http\Requests\StoreUserRequest;

  class UserController extends Controller
  {
      public function store(StoreUserRequest $request)
      {
          $user = UserData::fromRequest($request); // only name and email

          // ...
      }
  }
  ```

:::warning Plain requests are not validated
For an ordinary `Illuminate\Http\Request`, `fromRequest()` uses every input field as is. To build from input you validated yourself, pass it to `fromArray()`: `UserData::fromArray($request->validate([...]))`.
:::

### From a Model

`fromModel()` is `fromArray($model->toArray())`, so Eloquent decides what is included: casts, accessors in `$appends`, `$hidden` and `$visible`, and relations that are already loaded.

```php title="app/Data/ProfileData.php"
namespace App\Data;

use Pharaonic\Laravel\Architecture\Data;

class ProfileData extends Data
{
    public function __construct(
        public string $name,
        public string $email,
        public ?AddressData $address = null,   // filled when the relation is loaded
    ) {}
}
```

```php
$profile = ProfileData::fromModel($user->load('address'));
```

It never loads relations on its own and never reveals hidden attributes. Accessors run as part of Eloquent's serialization.

### Nested Data

A parameter typed with a concrete Data class is built from an array automatically; an instance of that class is accepted as is.

```php title="app/Data/AddressData.php"
namespace App\Data;

use Pharaonic\Laravel\Architecture\Data;

class AddressData extends Data
{
    public function __construct(
        public string $city,
        public ?string $street = null,
    ) {}
}
```

```php title="app/Data/PersonData.php"
class PersonData extends Data
{
    public function __construct(
        public string $name,
        public AddressData $address,
        public ?AddressData $billing = null,
    ) {}
}

$person = PersonData::fromArray([
    'name' => 'Ahmed',
    'address' => ['city' => 'Alexandria'],
]);

$person->address->city; // "Alexandria"
```

Union types such as `AddressData|array` are never guessed: the value is passed to the constructor unchanged. For lists of Data, use the [DataCollection](#data-attributes) attribute.

### Serialization

`toArray()` returns the object's initialized public properties, with nested Data, arrays and collections converted recursively. `jsonSerialize()` returns the same array, and `toJson()` encodes it.

```php
$user->toArray();                            // ['name' => 'Ahmed', 'email' => 'user@example.com', 'active' => true]
$user->toJson(JSON_PRETTY_PRINT);            // your JSON options are respected
return response()->json($user);             // Data is JsonSerializable
```

- Static, protected and private properties are never included, and no getter is called.
- A typed public property that was never initialized is left out instead of failing.
- Values implementing `Arrayable`, such as models and collections, are converted with their own `toArray()`, as Laravel's collections do. Other objects are left for `json_encode`.
- `toJson()` throws a `JsonException` when the data cannot be encoded, for example invalid UTF-8; it never returns `false`.
- A Data object that contains itself throws a `LogicException` instead of recursing forever.

### Updating a Copy

`with()` returns a new instance of the same class with some fields replaced, and leaves the original unchanged.

```php
$updated = $user->with(['name' => 'Mohamed']);

$user->name;    // "Ahmed"
$updated->name; // "Mohamed"
```

- Use PHP property names, not `MapName` names. An unknown key throws `InvalidArgumentException`.
- Every other field is copied from the current object, including hidden and protected promoted properties.
- New values follow the same rules as `fromArray()`: types, nested Data and collections.
- The new object is built through the constructor, so readonly properties (PHP 8.1+) work.
- Nested objects are copied by reference; `with()` is not a deep clone.

:::info Constructors with non-promoted parameters
`with()` copies each constructor parameter from the property of the same name. When a parameter has no such property, `with()` throws a `LogicException`. Variadic constructor parameters are not supported by any hydration method.
:::
