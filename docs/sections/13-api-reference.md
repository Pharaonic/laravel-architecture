## API Reference

All classes are in the `Pharaonic\Laravel\Architecture` namespace.

### Action

| Method | Description | Returns |
| --- | --- | --- |
| `static make(array $parameters = [])` | Resolves the class through the container; `$parameters` overrides constructor parameters by name | `static` |
| `__invoke(mixed ...$arguments)` | Calls your `handle()` with the same positional and named arguments | `mixed` (`null` for a `void` handler) |
| `protected tasks(mixed $payload, array $tasks)` | Sends `$payload` through Laravel's pipeline | `mixed`, what the pipeline returns |

### Task

| Method | Description | Returns |
| --- | --- | --- |
| `static make(array $parameters = [])` | Resolves the class through the container | `static` |
| `__invoke(mixed ...$arguments)` | Calls your `handle()` | `mixed` |

### Service

| Method | Description | Returns |
| --- | --- | --- |
| `static make(array $parameters = [])` | Resolves the class through the container | `static` |

### Data

Implements `Illuminate\Contracts\Support\Arrayable`, `Illuminate\Contracts\Support\Jsonable` and `JsonSerializable`.

| Method | Description | Returns |
| --- | --- | --- |
| `static fromArray(array $data)` | Builds the object through its constructor from an associative array | `static` |
| `static fromRequest(Request $request)` | `validated()` of a FormRequest, `all()` of any other request, then `fromArray()` | `static` |
| `static fromModel(Model $model)` | `fromArray($model->toArray())` | `static` |
| `toArray()` | Initialized public properties by external name, without hidden ones, converted recursively | `array` |
| `toJson($options = 0)` | JSON of `toArray()` with your `json_encode` options | `string` |
| `jsonSerialize()` | Same as `toArray()` | `array` |
| `with(array $attributes)` | A new instance with the given fields, by PHP name, replaced | `static` |

### Attributes

| Attribute | Target | Effect |
| --- | --- | --- |
| `Attributes\MapName(string $name)` | Property or constructor parameter | External name for hydration and serialization |
| `Attributes\Hidden` | Property or constructor parameter | Left out of `toArray()`, `toJson()` and `jsonSerialize()` |
| `Attributes\DataCollection(string $class)` | `array` or `Collection` property or parameter | Builds each element as `$class` |

### Context

An empty abstract class with no methods.

### Exceptions

The package uses PHP's own exceptions; it defines none.

| Exception | Thrown when |
| --- | --- |
| `BadMethodCallException` | An Action or Task is invoked without a `handle()` method |
| `InvalidArgumentException` | `fromArray()` misses a required field; `with()` gets a key that is not a constructor parameter |
| `TypeError` | A value does not match its declared type, or a `DataCollection` element is not an array or an instance of its class |
| `LogicException` | A Data class declares duplicate or conflicting `MapName`s, an empty `MapName`, an invalid `DataCollection`, or a variadic constructor; `with()` cannot copy a parameter; a Data object contains itself |
| `JsonException` | `toJson()` cannot encode the data |

### Commands

| Command | Arguments and options |
| --- | --- |
| `make:action` | `{name}` `--path=` `--force` |
| `make:task` | `{name}` `--path=` `--force` `--pipeline` |
| `make:service` | `{name}` `--path=` `--force` `--business` `--integration` `--boundary` |
| `make:data` | `{name}` `--path=` `--force` |
| `make:context` | `{name}` `--path=` `--force` |

Each command returns `0` when it writes the class and `1` when it refuses (an existing file without `--force`, an invalid name, or a folder no PSR-4 mapping covers). Generated classes start with `declare(strict_types=1);`.

### Publish Tags

| Tag | Publishes |
| --- | --- |
| `architecture-stubs` | The generator stubs to `stubs/architecture` |
| `pharaonic-stubs`, `laravel-architecture`, `pharaonic` | The same files |
