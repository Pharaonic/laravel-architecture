<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Unit;

use Pharaonic\Laravel\Architecture\Context;
use Pharaonic\Laravel\Architecture\Data;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\OrderContext;
use Pharaonic\Laravel\Architecture\Tests\TestCase;
use ReflectionClass;

final class ContextTest extends TestCase
{
    public function test_it_is_an_independent_empty_abstract_class(): void
    {
        $reflection = new ReflectionClass(Context::class);

        $this->assertTrue($reflection->isAbstract());
        $this->assertFalse($reflection->getParentClass());
        $this->assertSame([], $reflection->getInterfaceNames());
        $this->assertSame([], $reflection->getMethods());
        $this->assertSame([], $reflection->getProperties());
        $this->assertFalse(is_subclass_of(Context::class, Data::class));
    }

    public function test_instances_are_built_with_new_and_mutable_independently(): void
    {
        $first = new OrderContext('Ahmed');
        $second = new OrderContext('Mohamed');

        $first->total = 10;
        $first->steps[] = 'validate';

        $this->assertSame(10.0, $first->total);
        $this->assertSame(0.0, $second->total);
        $this->assertSame([], $second->steps);
        $this->assertFalse($this->app->bound(OrderContext::class));
    }
}
