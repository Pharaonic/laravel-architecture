<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Feature;

use BadMethodCallException;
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
use Pharaonic\Laravel\Architecture\Tests\TestCase;
use ReflectionClass;
use RuntimeException;

final class ExecutableComponentsTest extends TestCase
{
    public function test_base_classes_are_abstract(): void
    {
        foreach ([Action::class, Task::class, Service::class] as $class) {
            $this->assertTrue((new ReflectionClass($class))->isAbstract(), $class);
        }
    }

    public function test_base_classes_declare_no_handle_method(): void
    {
        $this->assertFalse(method_exists(Action::class, 'handle'));
        $this->assertFalse(method_exists(Task::class, 'handle'));
        $this->assertFalse(method_exists(Service::class, 'handle'));
        $this->assertFalse(method_exists(Service::class, '__invoke'));
    }

    public function test_make_resolves_the_called_class_with_its_dependencies(): void
    {
        $action = GreetAction::make();

        $this->assertInstanceOf(GreetAction::class, $action);
        $this->assertInstanceOf(Greeter::class, $action->greeter);
        $this->assertSame('!', $action->suffix);
        $this->assertInstanceOf(DoubleTask::class, DoubleTask::make());
        $this->assertInstanceOf(PricingService::class, PricingService::make());
    }

    public function test_make_passes_named_constructor_overrides(): void
    {
        $this->assertSame('?', GreetAction::make(['suffix' => '?'])->suffix);
        $this->assertSame(2.0, PricingService::make(['rate' => 2.0])->rate);
    }

    public function test_make_respects_container_bindings(): void
    {
        $greeter = new Greeter;
        $this->app->instance(Greeter::class, $greeter);

        $this->assertSame($greeter, GreetAction::make()->greeter);

        $bound = new GreetAction(new Greeter, '.');
        $this->app->instance(GreetAction::class, $bound);

        $this->assertSame($bound, GreetAction::make());
    }

    public function test_make_imposes_no_singleton_lifetime(): void
    {
        $this->assertNotSame(GreetAction::make(), GreetAction::make());
    }

    public function test_native_construction_and_container_injection_work(): void
    {
        $this->assertSame('Hello Ahmed!', (new GreetAction(new Greeter))->handle('Ahmed'));
        $this->assertSame('Hello Ahmed!', $this->app->call(fn (GreetAction $action): string => $action->handle('Ahmed')));
    }

    public function test_direct_and_invokable_calls_return_the_same_result(): void
    {
        $action = GreetAction::make();

        $this->assertSame('Hello Ahmed.!', $action->handle('Ahmed', '.'));
        $this->assertSame('Hello Ahmed.!', $action('Ahmed', '.'));
        $this->assertSame(8, DoubleTask::make()(4));
    }

    public function test_invoke_forwards_named_arguments(): void
    {
        $action = GreetAction::make();

        $this->assertSame('Hello Ahmed?!', $action(punctuation: '?', name: 'Ahmed'));
        $this->assertSame('Hello Ahmed?!', $action('Ahmed', punctuation: '?'));
        $this->assertSame(6, DoubleTask::make()(number: 3));
    }

    public function test_invoke_of_a_void_handler_returns_null(): void
    {
        $action = VoidAction::make();

        $this->assertNull($action());
        $this->assertSame(1, $action->calls);
    }

    public function test_exceptions_propagate(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed.');

        FailingAction::make()();
    }

    public function test_invoke_without_handle_fails_clearly(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('['.HandlerlessAction::class.'] must define a handle() method.');

        HandlerlessAction::make()();
    }

    public function test_services_have_any_number_of_public_methods(): void
    {
        $service = PricingService::make(['rate' => 2.0]);

        $this->assertSame(20.0, $service->price(10));
        $this->assertSame(9.0, $service->discount(10, 10));
        $this->assertFalse(is_callable($service));
    }
}
