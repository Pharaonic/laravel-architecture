<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Architecture\ArchitectureServiceProvider;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\GreetAction;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\VoidAction;
use Pharaonic\Laravel\Architecture\Tests\TestCase;

final class ServiceProviderTest extends TestCase
{
    public function test_it_is_registered(): void
    {
        $this->assertNotEmpty($this->app->getProviders(ArchitectureServiceProvider::class));
    }

    public function test_it_registers_the_generators(): void
    {
        $commands = array_keys($this->app->make(Kernel::class)->all());

        foreach (['make:action', 'make:task', 'make:service', 'make:data', 'make:context'] as $command) {
            $this->assertContains($command, $commands);
        }
    }

    public function test_it_publishes_the_stubs_under_four_tags(): void
    {
        foreach (['pharaonic', 'laravel-architecture', 'pharaonic-stubs', 'architecture-stubs'] as $tag) {
            $paths = ServiceProvider::pathsToPublish(ArchitectureServiceProvider::class, $tag);

            $this->assertSame([$this->app->basePath('stubs/architecture')], array_values($paths), $tag);
        }
    }

    public function test_it_adds_no_configuration_or_bindings(): void
    {
        $this->assertNull(config('pharaonic.architecture'));
        $this->assertFalse($this->app->bound(GreetAction::class));
    }

    public function test_native_mocking_works_through_make(): void
    {
        $mock = $this->mock(GreetAction::class, function ($mock): void {
            $mock->shouldReceive('handle')->once()->with('Ahmed')->andReturn('mocked');
        });

        $this->assertSame($mock, GreetAction::make());
        $this->assertSame('mocked', GreetAction::make()->handle('Ahmed'));
    }

    public function test_actions_add_no_transaction_and_native_transactions_work(): void
    {
        $this->app['config']->set('database.default', 'testing');
        $level = DB::transactionLevel();

        VoidAction::make()->handle();
        $this->assertSame($level, DB::transactionLevel());

        $inside = DB::transaction(fn (): int => DB::transactionLevel());
        $this->assertSame($level + 1, $inside);
    }
}
