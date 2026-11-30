<?php

declare(strict_types=1);

use Pharaonic\Laravel\Architecture\Action;
use Pharaonic\Laravel\Architecture\Service;
use Pharaonic\Laravel\Architecture\Task;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\DoubleTask;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\FailingAction;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\GreetAction;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\Greeter;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\HandlerlessAction;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\PricingService;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\VoidAction;

test('base classes are abstract', function () {
    foreach ([Action::class, Task::class, Service::class] as $class) {
        $this->assertTrue((new ReflectionClass($class))->isAbstract(), $class);
    }
});

test('base classes declare no handle method', function () {
    $this->assertFalse(method_exists(Action::class, 'handle'));
    $this->assertFalse(method_exists(Task::class, 'handle'));
    $this->assertFalse(method_exists(Service::class, 'handle'));
    $this->assertFalse(method_exists(Service::class, '__invoke'));
});

test('make resolves the called class with its dependencies', function () {
    $action = GreetAction::make();

    $this->assertInstanceOf(GreetAction::class, $action);
    $this->assertInstanceOf(Greeter::class, $action->greeter);
    $this->assertSame('!', $action->suffix);
    $this->assertInstanceOf(DoubleTask::class, DoubleTask::make());
    $this->assertInstanceOf(PricingService::class, PricingService::make());
});

test('make passes named constructor overrides', function () {
    $this->assertSame('?', GreetAction::make(['suffix' => '?'])->suffix);
    $this->assertSame(2.0, PricingService::make(['rate' => 2.0])->rate);
});

test('make respects container bindings', function () {
    $greeter = new Greeter;
    $this->app->instance(Greeter::class, $greeter);

    $this->assertSame($greeter, GreetAction::make()->greeter);

    $bound = new GreetAction(new Greeter, '.');
    $this->app->instance(GreetAction::class, $bound);

    $this->assertSame($bound, GreetAction::make());
});

test('make imposes no singleton lifetime', function () {
    $this->assertNotSame(GreetAction::make(), GreetAction::make());
});

test('native construction and container injection work', function () {
    $this->assertSame('Hello Ahmed!', (new GreetAction(new Greeter))->handle('Ahmed'));
    $this->assertSame('Hello Ahmed!', $this->app->call(fn (GreetAction $action): string => $action->handle('Ahmed')));
});

test('direct and invokable calls return the same result', function () {
    $action = GreetAction::make();

    $this->assertSame('Hello Ahmed.!', $action->handle('Ahmed', '.'));
    $this->assertSame('Hello Ahmed.!', $action('Ahmed', '.'));
    $this->assertSame(8, DoubleTask::make()(4));
});

test('invoke forwards named arguments', function () {
    $action = GreetAction::make();

    $this->assertSame('Hello Ahmed?!', $action(punctuation: '?', name: 'Ahmed'));
    $this->assertSame('Hello Ahmed?!', $action('Ahmed', punctuation: '?'));
    $this->assertSame(6, DoubleTask::make()(number: 3));
});

test('invoke of a void handler returns null', function () {
    $action = VoidAction::make();

    $this->assertNull($action());
    $this->assertSame(1, $action->calls);
});

test('exceptions propagate', function () {
    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('Failed.');

    FailingAction::make()();
});

test('invoke without handle fails clearly', function () {
    $this->expectException(BadMethodCallException::class);
    $this->expectExceptionMessage('['.HandlerlessAction::class.'] must define a handle() method.');

    HandlerlessAction::make()();
});

test('services have any number of public methods', function () {
    $service = PricingService::make(['rate' => 2.0]);

    $this->assertSame(20.0, $service->price(10));
    $this->assertSame(9.0, $service->discount(10, 10));
    $this->assertFalse(is_callable($service));
});
