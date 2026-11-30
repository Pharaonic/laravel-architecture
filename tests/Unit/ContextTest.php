<?php

declare(strict_types=1);

use Pharaonic\Laravel\Architecture\Context;
use Pharaonic\Laravel\Architecture\Data;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\OrderContext;

test('it is an independent empty abstract class', function () {
    $reflection = new ReflectionClass(Context::class);

    $this->assertTrue($reflection->isAbstract());
    $this->assertFalse($reflection->getParentClass());
    $this->assertSame([], $reflection->getInterfaceNames());
    $this->assertSame([], $reflection->getMethods());
    $this->assertSame([], $reflection->getProperties());
    $this->assertFalse(is_subclass_of(Context::class, Data::class));
});

test('instances are built with new and mutable independently', function () {
    $first = new OrderContext('Ahmed');
    $second = new OrderContext('Mohamed');

    $first->total = 10;
    $first->steps[] = 'validate';

    $this->assertSame(10.0, $first->total);
    $this->assertSame(0.0, $second->total);
    $this->assertSame([], $second->steps);
    $this->assertFalse($this->app->bound(OrderContext::class));
});
