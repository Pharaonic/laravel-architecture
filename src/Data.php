<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use JsonSerializable;
use LogicException;
use Pharaonic\Laravel\Architecture\Attributes\DataCollection;
use Pharaonic\Laravel\Architecture\Attributes\Hidden;
use Pharaonic\Laravel\Architecture\Attributes\MapName;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use TypeError;

/**
 * A typed data transfer object, hydrated through its constructor.
 *
 * @phpstan-type Field array{
 *     name: string,
 *     external: string,
 *     hidden: bool,
 *     parameter: ReflectionParameter|null,
 *     property: ReflectionProperty|null,
 *     nested: class-string<Data>|null,
 *     collection: class-string<Data>|null,
 *     asCollection: bool
 * }
 * @phpstan-type Schema array{parameters: array<string, Field>, properties: array<string, Field>}
 *
 * @implements Arrayable<string, mixed>
 */
abstract class Data implements Arrayable, Jsonable, JsonSerializable
{
    /**
     * Fields per class: constructor parameters, then serializable properties, by PHP name.
     *
     * @var array<string, Schema>
     */
    private static array $schemas = [];

    /**
     * Data objects being serialized, to stop on a cycle.
     *
     * @var array<int, true>
     */
    private static array $serializing = [];

    /**
     * Create an instance from an associative array keyed by field name
     * (or by the MapName of a field). Extra keys are ignored.
     *
     * @param  array<array-key, mixed>  $data
     *
     * @throws InvalidArgumentException When a required field is missing.
     * @throws TypeError When a value does not match its declared type.
     * @throws LogicException When the class declares its fields in an unsupported way.
     */
    public static function fromArray(array $data): static
    {
        $arguments = [];

        foreach (self::schema(static::class)['parameters'] as $name => $field) {
            if (array_key_exists($field['external'], $data)) {
                $arguments[$name] = self::cast(static::class, $field, $data[$field['external']]);
            } elseif ($field['parameter'] === null || ! $field['parameter']->isDefaultValueAvailable()) {
                throw new InvalidArgumentException(sprintf(
                    'The field [%s]%s is required to create [%s].',
                    $field['external'],
                    $field['external'] === $name ? '' : ' ('.$name.')',
                    static::class
                ));
            }
        }

        $class = static::class;

        // Built here, with strict types: the constructor receives the values unchanged.
        return new $class(...$arguments);
    }

    /**
     * Create an instance from the validated input of a FormRequest,
     * or from all the input of any other request (not validated).
     */
    public static function fromRequest(Request $request): static
    {
        // validated() takes an optional key from Laravel 9 on, so it is typed as mixed there.
        $input = $request instanceof FormRequest ? (array) $request->validated() : $request->all();

        return static::fromArray($input);
    }

    /**
     * Create an instance from the model's array form, as Eloquent serializes it.
     */
    public static function fromModel(Model $model): static
    {
        return static::fromArray($model->toArray());
    }

    /**
     * The initialized public properties, by external name, without hidden ones;
     * nested Data, arrays and collections are converted recursively.
     *
     * @return array<string, mixed>
     *
     * @throws LogicException When the data contains itself.
     */
    public function toArray(): array
    {
        $id = spl_object_id($this);

        if (isset(self::$serializing[$id])) {
            throw new LogicException(sprintf('[%s] cannot be serialized: it contains itself.', static::class));
        }

        self::$serializing[$id] = true;

        try {
            $result = [];

            foreach (self::schema(static::class)['properties'] as $field) {
                $property = $field['property'];

                if ($field['hidden'] || $property === null || ! $property->isInitialized($this)) {
                    continue;
                }

                $result[$field['external']] = self::serialize($property->getValue($this));
            }

            return $result;
        } finally {
            unset(self::$serializing[$id]);
        }
    }

    /**
     * @param  int  $options
     *
     * @throws \JsonException When the data cannot be encoded.
     */
    public function toJson($options = 0): string
    {
        return json_encode($this->jsonSerialize(), (int) $options | JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * A new instance with the given fields (by PHP name) replaced; this instance is unchanged.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws InvalidArgumentException When a key is not a constructor parameter.
     * @throws TypeError When a value does not match its declared type.
     * @throws LogicException When a constructor parameter has no readable property to copy.
     */
    public function with(array $attributes): static
    {
        $parameters = self::schema(static::class)['parameters'];

        foreach (array_keys($attributes) as $key) {
            if (! isset($parameters[$key])) {
                throw new InvalidArgumentException(sprintf('[%s] has no constructor parameter [%s].', static::class, $key));
            }
        }

        $arguments = [];

        foreach ($parameters as $name => $field) {
            $arguments[$name] = array_key_exists($name, $attributes)
                ? self::cast(static::class, $field, $attributes[$name])
                : $this->current($field);
        }

        $class = static::class;

        // Built here, with strict types: the constructor receives the values unchanged.
        return new $class(...$arguments);
    }

    private static function serialize(mixed $value): mixed
    {
        if ($value instanceof Collection) {
            $value = $value->all();
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::serialize($item);
            }

            return $value;
        }

        // Data included: Arrayable, as Laravel's collections convert their items.
        return $value instanceof Arrayable ? $value->toArray() : $value;
    }

    /**
     * The value of a field of this instance, for with().
     *
     * @param  Field  $field
     */
    private function current(array $field): mixed
    {
        if ($field['property'] === null) {
            throw new LogicException(sprintf(
                '[%s] cannot be copied with with(): its constructor parameter [%s] has no property of the same name.',
                static::class,
                $field['name']
            ));
        }

        // Bound to the object's own class, so protected and private properties are read
        // without ReflectionProperty::setAccessible(), deprecated as of PHP 8.5.
        // Uninitialized typed properties are not part of get_object_vars().
        $values = (fn (): array => get_object_vars($this))->call($this);

        if (! array_key_exists($field['name'], $values)) {
            throw new LogicException(sprintf(
                '[%s] cannot be copied with with(): its property [%s] is not initialized.',
                static::class,
                $field['name']
            ));
        }

        return $values[$field['name']];
    }

    /**
     * Hydrate nested Data and Data collections; every other value is passed as given.
     *
     * @param  Field  $field
     */
    private static function cast(string $class, array $field, mixed $value): mixed
    {
        if ($field['collection'] !== null) {
            return self::collection($class, $field, $field['collection'], $value);
        }

        if ($field['nested'] !== null && is_array($value)) {
            return $field['nested']::fromArray($value);
        }

        return $value;
    }

    /**
     * @param  Field  $field
     * @param  class-string<Data>  $target
     */
    private static function collection(string $class, array $field, string $target, mixed $value): mixed
    {
        if (! is_array($value) && ! $value instanceof Collection) {
            return $value; // null, or a value the declared type rejects.
        }

        $items = [];

        foreach ($value as $key => $item) {
            if ($item instanceof $target) {
                $items[$key] = $item;
            } elseif (is_array($item)) {
                $items[$key] = $target::fromArray($item);
            } else {
                throw new TypeError(sprintf(
                    '[%s] field [%s] item [%s] must be an array or an instance of [%s], %s given.',
                    $class,
                    $field['name'],
                    $key,
                    $target,
                    get_debug_type($item)
                ));
            }
        }

        return $field['asCollection'] ? new Collection($items) : $items;
    }

    /**
     * @param  class-string<Data>  $class
     * @return Schema
     */
    private static function schema(string $class): array
    {
        if (isset(self::$schemas[$class])) {
            return self::$schemas[$class];
        }

        $reflection = new ReflectionClass($class);
        $parameters = [];

        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            if ($parameter->isVariadic()) {
                throw new LogicException(sprintf(
                    '[%s] cannot be hydrated: its constructor parameter [%s] is variadic.',
                    $class,
                    $parameter->getName()
                ));
            }

            $parameters[$parameter->getName()] = $parameter;
        }

        $properties = [];

        foreach ($reflection->getProperties() as $property) {
            if (! $property->isStatic()) {
                $properties[$property->getName()] = $property;
            }
        }

        $schema = ['parameters' => [], 'properties' => []];
        $externals = [];

        foreach (array_unique(array_merge(array_keys($parameters), array_keys($properties))) as $name) {
            $parameter = $parameters[$name] ?? null;
            $property = $properties[$name] ?? null;
            $public = $property !== null && $property->isPublic();

            if ($parameter === null && ! $public) {
                continue; // Internal state, neither hydrated nor serialized.
            }

            $field = self::field($reflection, $name, $parameter, $property);

            if (isset($externals[$field['external']])) {
                throw new LogicException(sprintf(
                    '[%s] maps the fields [%s] and [%s] to the same name [%s].',
                    $class,
                    $externals[$field['external']],
                    $name,
                    $field['external']
                ));
            }

            $externals[$field['external']] = $name;

            if ($parameter !== null) {
                $schema['parameters'][$name] = $field;
            }

            if ($public) {
                $schema['properties'][$name] = $field;
            }
        }

        return self::$schemas[$class] = $schema;
    }

    /**
     * @param  ReflectionClass<object>  $class
     * @return Field
     */
    private static function field(ReflectionClass $class, string $name, ?ReflectionParameter $parameter, ?ReflectionProperty $property): array
    {
        // A promoted parameter carries the same attributes as its property: read them once.
        $sources = array_filter([$property, $parameter !== null && ! $parameter->isPromoted() ? $parameter : null]);

        $external = self::single($class, $name, $sources, MapName::class, static fn (MapName $map): string => $map->name) ?? $name;

        if ($external === '') {
            throw new LogicException(sprintf('[%s] field [%s] has an empty MapName.', $class->getName(), $name));
        }

        $hidden = false;

        foreach ($sources as $source) {
            $hidden = $hidden || $source->getAttributes(Hidden::class) !== [];
        }

        $field = [
            'name' => $name,
            'external' => $external,
            'hidden' => $hidden,
            'parameter' => $parameter,
            'property' => $property,
            'nested' => null,
            'collection' => null,
            'asCollection' => false,
        ];

        $type = ($parameter ?? $property)?->getType();
        $collection = self::single($class, $name, $sources, DataCollection::class, static fn (DataCollection $collection): string => $collection->class);

        if ($collection !== null) {
            if (! class_exists($collection) || ! is_subclass_of($collection, self::class) || (new ReflectionClass($collection))->isAbstract()) {
                throw new LogicException(sprintf(
                    '[%s] field [%s] declares a DataCollection of [%s], which is not a concrete Data class.',
                    $class->getName(),
                    $name,
                    $collection
                ));
            }

            $container = $type instanceof ReflectionNamedType ? $type->getName() : null;

            if ($container !== 'array' && $container !== Collection::class) {
                throw new LogicException(sprintf(
                    '[%s] field [%s] declares a DataCollection, so its type must be array or %s.',
                    $class->getName(),
                    $name,
                    Collection::class
                ));
            }

            $field['collection'] = $collection;
            $field['asCollection'] = $container === Collection::class;

            return $field;
        }

        if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
            $nested = $type->getName() === 'self' ? $class->getName() : $type->getName();

            if (class_exists($nested) && is_subclass_of($nested, self::class) && ! (new ReflectionClass($nested))->isAbstract()) {
                $field['nested'] = $nested;
            }
        }

        return $field;
    }

    /**
     * The one value an attribute declares across a field's sources.
     *
     * @template A of object
     *
     * @param  ReflectionClass<object>  $class
     * @param  array<int, ReflectionParameter|ReflectionProperty>  $sources
     * @param  class-string<A>  $attribute
     * @param  callable(A): string  $value
     */
    private static function single(ReflectionClass $class, string $name, array $sources, string $attribute, callable $value): ?string
    {
        $values = [];

        foreach ($sources as $source) {
            foreach ($source->getAttributes($attribute) as $instance) {
                $values[] = $value($instance->newInstance());
            }
        }

        $values = array_values(array_unique($values));

        if (count($values) > 1) {
            throw new LogicException(sprintf(
                '[%s] field [%s] declares conflicting %s attributes: [%s].',
                $class->getName(),
                $name,
                class_basename($attribute),
                implode('], [', $values)
            ));
        }

        return $values[0] ?? null;
    }
}
