<?php

declare(strict_types=1);

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Support\Collection;
use Pharaonic\Laravel\Architecture\Data;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\AccountData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\AddressData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\ConflictingMapData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\DuplicateMapData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\EmptyMapData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\ExtraPropertiesData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\InvalidCollectionTargetData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\InvalidCollectionTypeData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\ItemData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\MixedData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\NodeData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\NonPromotedData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\NullableData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\OrderData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\PersonData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\PrivateData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\ReadonlyData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\UnionData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\UnreadableData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\UserData;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\VariadicData;

test('it is an abstract arrayable jsonable json serializable', function () {
    $this->assertTrue((new ReflectionClass(Data::class))->isAbstract());
    $this->assertInstanceOf(Arrayable::class, new ItemData('a'));
    $this->assertInstanceOf(Jsonable::class, new ItemData('a'));
    $this->assertInstanceOf(JsonSerializable::class, new ItemData('a'));
});

test('it hydrates by key in any order and ignores extra keys', function () {
    $user = UserData::fromArray(['email' => 'user@example.com', 'extra' => 1, 'name' => 'Ahmed']);

    $this->assertSame('Ahmed', $user->name);
    $this->assertSame('user@example.com', $user->email);
    $this->assertTrue($user->active);
    $this->assertFalse(property_exists($user, 'extra'));
});

test('it keeps explicit values over defaults', function () {
    $this->assertFalse(UserData::fromArray(['name' => 'a', 'email' => 'b', 'active' => false])->active);
});

test('a missing required field fails', function () {
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('The field [email] is required to create ['.UserData::class.'].');

    UserData::fromArray(['name' => 'Ahmed']);
});

test('a missing mapped field names both names', function () {
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('The field [first_name] (firstName) is required');

    AccountData::fromArray(['password' => 'secret']);
});

test('a nullable field without default is required', function () {
    $this->assertNull(NullableData::fromArray(['nickname' => null])->nickname);

    $this->expectException(InvalidArgumentException::class);

    NullableData::fromArray([]);
});

test('null is rejected for a non nullable type', function () {
    $this->expectException(TypeError::class);

    UserData::fromArray(['name' => null, 'email' => 'b']);
});

test('invalid scalars are not coerced', function () {
    $this->expectException(TypeError::class);

    UserData::fromArray(['name' => 123, 'email' => 'b']);
});

test('numeric strings are not coerced to int', function () {
    $this->expectException(TypeError::class);

    ItemData::fromArray(['sku' => 'a', 'quantity' => '2']);
});

test('int widens to float', function () {
    $this->assertSame(5.0, AccountData::fromArray(['first_name' => 'a', 'password' => 'p', 'score' => 5])->score);
});

test('nested data is hydrated from arrays or accepted as instances', function () {
    $address = new AddressData('Cairo');
    $person = PersonData::fromArray([
        'name' => 'Ahmed',
        'address' => ['city' => 'Alexandria'],
        'billing' => $address,
    ]);

    $this->assertInstanceOf(AddressData::class, $person->address);
    $this->assertSame('Alexandria', $person->address->city);
    $this->assertSame($address, $person->billing);
    $this->assertNull(PersonData::fromArray(['name' => 'a', 'address' => ['city' => 'b'], 'billing' => null])->billing);
});

test('nested data errors propagate', function () {
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('['.AddressData::class.']');

    PersonData::fromArray(['name' => 'Ahmed', 'address' => []]);
});

test('a self typed field is hydrated', function () {
    $node = NodeData::fromArray(['name' => 'root', 'child' => ['name' => 'leaf']]);

    $this->assertInstanceOf(NodeData::class, $node->child);
    $this->assertSame('leaf', $node->child->name);
});

test('union types are not guessed', function () {
    $this->assertSame(['city' => 'Cairo'], UnionData::fromArray(['value' => ['city' => 'Cairo']])->value);
});

test('data collections hydrate arrays and collections preserving keys', function () {
    $existing = new ItemData('b', 2);
    $order = OrderData::fromArray([
        'items' => ['first' => ['sku' => 'a'], 'second' => $existing],
        'extras' => [5 => ['sku' => 'c', 'quantity' => 3]],
    ]);

    $this->assertSame(['first', 'second'], array_keys($order->items));
    $this->assertInstanceOf(ItemData::class, $order->items['first']);
    $this->assertSame($existing, $order->items['second']);
    $this->assertInstanceOf(Collection::class, $order->extras);
    $this->assertSame([5], $order->extras->keys()->all());
    $this->assertSame(3, $order->extras[5]->quantity);
});

test('data collections accept a collection input and empty or null values', function () {
    $order = OrderData::fromArray(['items' => new Collection([['sku' => 'a']]), 'extras' => []]);

    $this->assertIsArray($order->items);
    $this->assertInstanceOf(ItemData::class, $order->items[0]);
    $this->assertTrue($order->extras !== null && $order->extras->isEmpty());
    $this->assertNull(OrderData::fromArray(['items' => [], 'extras' => null])->extras);
});

test('incompatible collection elements are rejected', function () {
    $this->expectException(TypeError::class);
    $this->expectExceptionMessage('item [1] must be an array or an instance of ['.ItemData::class.'], string given');

    OrderData::fromArray(['items' => [['sku' => 'a'], 'b']]);
});

test('a collection element of another data class is rejected', function () {
    $this->expectException(TypeError::class);

    OrderData::fromArray(['items' => [new AddressData('Cairo')]]);
});

test('a data collection of a non data class is rejected', function () {
    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('which is not a concrete Data class');

    InvalidCollectionTargetData::fromArray(['items' => []]);
});

test('a data collection on an unsupported type is rejected', function () {
    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('its type must be array or '.Collection::class);

    InvalidCollectionTypeData::fromArray(['items' => '']);
});

test('map name works in both directions', function () {
    $account = AccountData::fromArray(['first_name' => 'Ahmed', 'firstName' => 'ignored', 'password' => 'secret']);

    $this->assertSame('Ahmed', $account->firstName);
    $this->assertSame(['first_name' => 'Ahmed', 'score' => 0.0, 'address' => null], $account->toArray());
});

test('map name on a non promoted constructor parameter applies to its property', function () {
    $data = NonPromotedData::fromArray(['full_name' => 'Ahmed']);

    $this->assertSame('Ahmed', $data->name);
    $this->assertSame(['full_name' => 'Ahmed'], $data->toArray());
});

test('duplicate mappings are rejected', function () {
    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('maps the fields [a] and [b] to the same name [b]');

    DuplicateMapData::fromArray(['b' => 'x']);
});

test('conflicting mappings are rejected', function () {
    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('declares conflicting MapName attributes: [x], [y]');

    ConflictingMapData::fromArray(['x' => 'a']);
});

test('an empty mapping is rejected', function () {
    $this->expectException(LogicException::class);

    EmptyMapData::fromArray(['' => 'a']);
});

test('variadic constructors are rejected', function () {
    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('is variadic');

    VariadicData::fromArray(['tags' => ['a']]);
});

test('hidden fields are left out of every serialization', function () {
    $account = new AccountData('Ahmed', 'secret');
    $person = new PersonData('Ahmed', new AddressData('Cairo'));

    $this->assertArrayNotHasKey('password', $account->toArray());
    $this->assertArrayNotHasKey('password', $account->jsonSerialize());
    $this->assertStringNotContainsString('secret', $account->toJson());
    $this->assertStringNotContainsString('secret', (string) json_encode(['nested' => $account]));
    $this->assertSame('secret', $account->password);
    $this->assertSame(['name' => 'Ahmed', 'address' => ['city' => 'Cairo', 'street' => null], 'billing' => null], $person->toArray());
});

test('hidden fields are left out of nested serialization', function () {
    $order = new OrderData([new ItemData('a')]);
    $nested = new MixedData(['account' => new AccountData('Ahmed', 'secret')]);

    $this->assertSame(['items' => [['sku' => 'a', 'quantity' => 1]], 'extras' => null], $order->toArray());
    $this->assertSame(['value' => ['account' => ['first_name' => 'Ahmed', 'score' => 0.0, 'address' => null]]], $nested->toArray());
});

test('collections serialize recursively preserving keys', function () {
    $order = new OrderData(['x' => new ItemData('a')], new Collection([3 => new ItemData('b', 2)]));

    $this->assertSame(['items' => ['x' => ['sku' => 'a', 'quantity' => 1]], 'extras' => [3 => ['sku' => 'b', 'quantity' => 2]]], $order->toArray());
});

test('only initialized public instance properties are serialized', function () {
    $data = new ExtraPropertiesData('Ahmed');

    $this->assertEquals(['note' => null, 'name' => 'Ahmed'], $data->toArray());

    $data->later = 'now';

    $this->assertSame('now', $data->toArray()['later']);
});

test('a cycle fails instead of recursing forever', function () {
    $node = new NodeData('root');
    $node->child = $node;

    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('contains itself');

    $node->toArray();
});

test('a repeated instance that is not a cycle serializes', function () {
    $item = new ItemData('a');

    $this->assertCount(2, (new OrderData([$item, $item]))->toArray()['items']);
});

test('to json respects options', function () {
    $data = new MixedData(['path' => 'a/b', 'name' => "\u{00E9}"]);
    $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    $this->assertSame(json_encode(['value' => ['path' => 'a/b', 'name' => "\u{00E9}"]]), $data->toJson());
    $this->assertStringContainsString('a\\/b', $data->toJson());
    $this->assertSame(json_encode(['value' => ['path' => 'a/b', 'name' => "\u{00E9}"]], $flags), $data->toJson($flags));
    $this->assertStringContainsString('"a/b"', $data->toJson($flags));
    $this->assertSame(json_encode($data), $data->toJson());
});

test('to json surfaces encoding errors', function () {
    $this->expectException(JsonException::class);

    (new MixedData("\xB1\x31"))->toJson();
});

test('with returns a new instance and keeps the original', function () {
    $user = new UserData('Ahmed', 'ahmed@example.com', false);
    $updated = $user->with(['name' => 'Mohamed']);

    $this->assertNotSame($user, $updated);
    $this->assertInstanceOf(UserData::class, $updated);
    $this->assertSame('Ahmed', $user->name);
    $this->assertSame('Mohamed', $updated->name);
    $this->assertSame('ahmed@example.com', $updated->email);
    $this->assertFalse($updated->active);
});

test('with keeps hidden protected and mapped fields', function () {
    $account = new AccountData('Ahmed', 'secret', 1.5, new AddressData('Cairo'));
    $updated = $account->with(['firstName' => 'Mohamed']);

    $this->assertSame('Mohamed', $updated->firstName);
    $this->assertSame('secret', $updated->password);
    $this->assertSame(1.5, $updated->score);
    $this->assertSame($account->address, $updated->address);
    $this->assertSame('custom', (new ExtraPropertiesData('a', 'custom'))->with(['name' => 'b'])->secret());
});

test('with keeps private promoted properties', function () {
    $updated = (new PrivateData('a', 'secret'))->with(['name' => 'b']);

    $this->assertSame('b', $updated->name);
    $this->assertSame('secret', $updated->token());
    $this->assertSame(['name' => 'b'], $updated->toArray());
});

test('with applies hydration rules', function () {
    $person = (new PersonData('Ahmed', new AddressData('Cairo')))->with(['billing' => ['city' => 'Giza']]);
    $order = (new OrderData([]))->with(['extras' => [['sku' => 'a']]]);

    $this->assertInstanceOf(AddressData::class, $person->billing);
    $this->assertInstanceOf(Collection::class, $order->extras);

    $this->expectException(TypeError::class);

    (new UserData('a', 'b'))->with(['active' => 'yes']);
});

test('with rejects unknown and mapped keys', function () {
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('has no constructor parameter [first_name]');

    (new AccountData('Ahmed', 'secret'))->with(['first_name' => 'Mohamed']);
});

test('with fails when a parameter has no property to copy', function () {
    $this->expectException(LogicException::class);
    $this->expectExceptionMessage('its constructor parameter [name] has no property of the same name');

    (new UnreadableData('a'))->with([]);
});

test('readonly data is supported', function () {
    if (PHP_VERSION_ID < 80100) {
        $this->markTestSkipped('Readonly properties need PHP 8.1.');
    }

    // Not a .php file: Pint and PHP 8.0 cannot parse readonly properties.
    require_once __DIR__.'/../Fixtures/ReadonlyData.php81';

    $data = ReadonlyData::fromArray(['name' => 'Ahmed']);
    $updated = $data->with(['age' => 30]);

    $this->assertSame(['name' => 'Ahmed', 'age' => 0], $data->toArray());
    $this->assertSame(['name' => 'Ahmed', 'age' => 30], $updated->toArray());
});
