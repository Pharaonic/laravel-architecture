<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Unit;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use JsonException;
use JsonSerializable;
use LogicException;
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
use Pharaonic\Laravel\Architecture\Tests\TestCase;
use ReflectionClass;
use TypeError;

final class DataTest extends TestCase
{
    public function test_it_is_an_abstract_arrayable_jsonable_json_serializable(): void
    {
        $this->assertTrue((new ReflectionClass(Data::class))->isAbstract());
        $this->assertInstanceOf(Arrayable::class, new ItemData('a'));
        $this->assertInstanceOf(Jsonable::class, new ItemData('a'));
        $this->assertInstanceOf(JsonSerializable::class, new ItemData('a'));
    }

    public function test_it_hydrates_by_key_in_any_order_and_ignores_extra_keys(): void
    {
        $user = UserData::fromArray(['email' => 'user@example.com', 'extra' => 1, 'name' => 'Ahmed']);

        $this->assertSame('Ahmed', $user->name);
        $this->assertSame('user@example.com', $user->email);
        $this->assertTrue($user->active);
        $this->assertFalse(property_exists($user, 'extra'));
    }

    public function test_it_keeps_explicit_values_over_defaults(): void
    {
        $this->assertFalse(UserData::fromArray(['name' => 'a', 'email' => 'b', 'active' => false])->active);
    }

    public function test_a_missing_required_field_fails(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The field [email] is required to create ['.UserData::class.'].');

        UserData::fromArray(['name' => 'Ahmed']);
    }

    public function test_a_missing_mapped_field_names_both_names(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The field [first_name] (firstName) is required');

        AccountData::fromArray(['password' => 'secret']);
    }

    public function test_a_nullable_field_without_default_is_required(): void
    {
        $this->assertNull(NullableData::fromArray(['nickname' => null])->nickname);

        $this->expectException(InvalidArgumentException::class);

        NullableData::fromArray([]);
    }

    public function test_null_is_rejected_for_a_non_nullable_type(): void
    {
        $this->expectException(TypeError::class);

        UserData::fromArray(['name' => null, 'email' => 'b']);
    }

    public function test_invalid_scalars_are_not_coerced(): void
    {
        $this->expectException(TypeError::class);

        UserData::fromArray(['name' => 123, 'email' => 'b']);
    }

    public function test_numeric_strings_are_not_coerced_to_int(): void
    {
        $this->expectException(TypeError::class);

        ItemData::fromArray(['sku' => 'a', 'quantity' => '2']);
    }

    public function test_int_widens_to_float(): void
    {
        $this->assertSame(5.0, AccountData::fromArray(['first_name' => 'a', 'password' => 'p', 'score' => 5])->score);
    }

    public function test_nested_data_is_hydrated_from_arrays_or_accepted_as_instances(): void
    {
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
    }

    public function test_nested_data_errors_propagate(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('['.AddressData::class.']');

        PersonData::fromArray(['name' => 'Ahmed', 'address' => []]);
    }

    public function test_a_self_typed_field_is_hydrated(): void
    {
        $node = NodeData::fromArray(['name' => 'root', 'child' => ['name' => 'leaf']]);

        $this->assertInstanceOf(NodeData::class, $node->child);
        $this->assertSame('leaf', $node->child->name);
    }

    public function test_union_types_are_not_guessed(): void
    {
        $this->assertSame(['city' => 'Cairo'], UnionData::fromArray(['value' => ['city' => 'Cairo']])->value);
    }

    public function test_data_collections_hydrate_arrays_and_collections_preserving_keys(): void
    {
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
    }

    public function test_data_collections_accept_a_collection_input_and_empty_or_null_values(): void
    {
        $order = OrderData::fromArray(['items' => new Collection([['sku' => 'a']]), 'extras' => []]);

        $this->assertIsArray($order->items);
        $this->assertInstanceOf(ItemData::class, $order->items[0]);
        $this->assertTrue($order->extras !== null && $order->extras->isEmpty());
        $this->assertNull(OrderData::fromArray(['items' => [], 'extras' => null])->extras);
    }

    public function test_incompatible_collection_elements_are_rejected(): void
    {
        $this->expectException(TypeError::class);
        $this->expectExceptionMessage('item [1] must be an array or an instance of ['.ItemData::class.'], string given');

        OrderData::fromArray(['items' => [['sku' => 'a'], 'b']]);
    }

    public function test_a_collection_element_of_another_data_class_is_rejected(): void
    {
        $this->expectException(TypeError::class);

        OrderData::fromArray(['items' => [new AddressData('Cairo')]]);
    }

    public function test_a_data_collection_of_a_non_data_class_is_rejected(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('which is not a concrete Data class');

        InvalidCollectionTargetData::fromArray(['items' => []]);
    }

    public function test_a_data_collection_on_an_unsupported_type_is_rejected(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('its type must be array or '.Collection::class);

        InvalidCollectionTypeData::fromArray(['items' => '']);
    }

    public function test_map_name_works_in_both_directions(): void
    {
        $account = AccountData::fromArray(['first_name' => 'Ahmed', 'firstName' => 'ignored', 'password' => 'secret']);

        $this->assertSame('Ahmed', $account->firstName);
        $this->assertSame(['first_name' => 'Ahmed', 'score' => 0.0, 'address' => null], $account->toArray());
    }

    public function test_map_name_on_a_non_promoted_constructor_parameter_applies_to_its_property(): void
    {
        $data = NonPromotedData::fromArray(['full_name' => 'Ahmed']);

        $this->assertSame('Ahmed', $data->name);
        $this->assertSame(['full_name' => 'Ahmed'], $data->toArray());
    }

    public function test_duplicate_mappings_are_rejected(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('maps the fields [a] and [b] to the same name [b]');

        DuplicateMapData::fromArray(['b' => 'x']);
    }

    public function test_conflicting_mappings_are_rejected(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('declares conflicting MapName attributes: [x], [y]');

        ConflictingMapData::fromArray(['x' => 'a']);
    }

    public function test_an_empty_mapping_is_rejected(): void
    {
        $this->expectException(LogicException::class);

        EmptyMapData::fromArray(['' => 'a']);
    }

    public function test_variadic_constructors_are_rejected(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('is variadic');

        VariadicData::fromArray(['tags' => ['a']]);
    }

    public function test_hidden_fields_are_left_out_of_every_serialization(): void
    {
        $account = new AccountData('Ahmed', 'secret');
        $person = new PersonData('Ahmed', new AddressData('Cairo'));

        $this->assertArrayNotHasKey('password', $account->toArray());
        $this->assertArrayNotHasKey('password', $account->jsonSerialize());
        $this->assertStringNotContainsString('secret', $account->toJson());
        $this->assertStringNotContainsString('secret', (string) json_encode(['nested' => $account]));
        $this->assertSame('secret', $account->password);
        $this->assertSame(['name' => 'Ahmed', 'address' => ['city' => 'Cairo', 'street' => null], 'billing' => null], $person->toArray());
    }

    public function test_hidden_fields_are_left_out_of_nested_serialization(): void
    {
        $order = new OrderData([new ItemData('a')]);
        $nested = new MixedData(['account' => new AccountData('Ahmed', 'secret')]);

        $this->assertSame(['items' => [['sku' => 'a', 'quantity' => 1]], 'extras' => null], $order->toArray());
        $this->assertSame(['value' => ['account' => ['first_name' => 'Ahmed', 'score' => 0.0, 'address' => null]]], $nested->toArray());
    }

    public function test_collections_serialize_recursively_preserving_keys(): void
    {
        $order = new OrderData(['x' => new ItemData('a')], new Collection([3 => new ItemData('b', 2)]));

        $this->assertSame(['items' => ['x' => ['sku' => 'a', 'quantity' => 1]], 'extras' => [3 => ['sku' => 'b', 'quantity' => 2]]], $order->toArray());
    }

    public function test_only_initialized_public_instance_properties_are_serialized(): void
    {
        $data = new ExtraPropertiesData('Ahmed');

        $this->assertEquals(['note' => null, 'name' => 'Ahmed'], $data->toArray());

        $data->later = 'now';

        $this->assertSame('now', $data->toArray()['later']);
    }

    public function test_a_cycle_fails_instead_of_recursing_forever(): void
    {
        $node = new NodeData('root');
        $node->child = $node;

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('contains itself');

        $node->toArray();
    }

    public function test_a_repeated_instance_that_is_not_a_cycle_serializes(): void
    {
        $item = new ItemData('a');

        $this->assertCount(2, (new OrderData([$item, $item]))->toArray()['items']);
    }

    public function test_to_json_respects_options(): void
    {
        $data = new MixedData(['path' => 'a/b', 'name' => "\u{00E9}"]);
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

        $this->assertSame(json_encode(['value' => ['path' => 'a/b', 'name' => "\u{00E9}"]]), $data->toJson());
        $this->assertStringContainsString('a\\/b', $data->toJson());
        $this->assertSame(json_encode(['value' => ['path' => 'a/b', 'name' => "\u{00E9}"]], $flags), $data->toJson($flags));
        $this->assertStringContainsString('"a/b"', $data->toJson($flags));
        $this->assertSame(json_encode($data), $data->toJson());
    }

    public function test_to_json_surfaces_encoding_errors(): void
    {
        $this->expectException(JsonException::class);

        (new MixedData("\xB1\x31"))->toJson();
    }

    public function test_with_returns_a_new_instance_and_keeps_the_original(): void
    {
        $user = new UserData('Ahmed', 'ahmed@example.com', false);
        $updated = $user->with(['name' => 'Mohamed']);

        $this->assertNotSame($user, $updated);
        $this->assertInstanceOf(UserData::class, $updated);
        $this->assertSame('Ahmed', $user->name);
        $this->assertSame('Mohamed', $updated->name);
        $this->assertSame('ahmed@example.com', $updated->email);
        $this->assertFalse($updated->active);
    }

    public function test_with_keeps_hidden_protected_and_mapped_fields(): void
    {
        $account = new AccountData('Ahmed', 'secret', 1.5, new AddressData('Cairo'));
        $updated = $account->with(['firstName' => 'Mohamed']);

        $this->assertSame('Mohamed', $updated->firstName);
        $this->assertSame('secret', $updated->password);
        $this->assertSame(1.5, $updated->score);
        $this->assertSame($account->address, $updated->address);
        $this->assertSame('custom', (new ExtraPropertiesData('a', 'custom'))->with(['name' => 'b'])->secret());
    }

    public function test_with_keeps_private_promoted_properties(): void
    {
        $updated = (new PrivateData('a', 'secret'))->with(['name' => 'b']);

        $this->assertSame('b', $updated->name);
        $this->assertSame('secret', $updated->token());
        $this->assertSame(['name' => 'b'], $updated->toArray());
    }

    public function test_with_applies_hydration_rules(): void
    {
        $person = (new PersonData('Ahmed', new AddressData('Cairo')))->with(['billing' => ['city' => 'Giza']]);
        $order = (new OrderData([]))->with(['extras' => [['sku' => 'a']]]);

        $this->assertInstanceOf(AddressData::class, $person->billing);
        $this->assertInstanceOf(Collection::class, $order->extras);

        $this->expectException(TypeError::class);

        (new UserData('a', 'b'))->with(['active' => 'yes']);
    }

    public function test_with_rejects_unknown_and_mapped_keys(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('has no constructor parameter [first_name]');

        (new AccountData('Ahmed', 'secret'))->with(['first_name' => 'Mohamed']);
    }

    public function test_with_fails_when_a_parameter_has_no_property_to_copy(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('its constructor parameter [name] has no property of the same name');

        (new UnreadableData('a'))->with([]);
    }

    public function test_readonly_data_is_supported(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $this->markTestSkipped('Readonly properties need PHP 8.1.');
        }

        // Not a .php file: Pint and PHP 8.0 cannot parse readonly properties.
        require_once __DIR__.'/../Fixtures/ReadonlyData.php81';

        $data = ReadonlyData::fromArray(['name' => 'Ahmed']);
        $updated = $data->with(['age' => 30]);

        $this->assertSame(['name' => 'Ahmed', 'age' => 0], $data->toArray());
        $this->assertSame(['name' => 'Ahmed', 'age' => 30], $updated->toArray());
    }
}
