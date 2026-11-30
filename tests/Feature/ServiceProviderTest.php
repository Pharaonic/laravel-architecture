<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Architecture\ArchitectureServiceProvider;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\GreetAction;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\VoidAction;

test('it is registered', function () {
    $this->assertNotEmpty($this->app->getProviders(ArchitectureServiceProvider::class));
});

test('it registers the generators', function () {
    $commands = array_keys($this->app->make(Kernel::class)->all());

    foreach (['make:action', 'make:task', 'make:service', 'make:data', 'make:context'] as $command) {
        $this->assertContains($command, $commands);
    }
});

test('it publishes the stubs under four tags', function () {
    foreach (['pharaonic', 'laravel-architecture', 'pharaonic-stubs', 'architecture-stubs'] as $tag) {
        $paths = ServiceProvider::pathsToPublish(ArchitectureServiceProvider::class, $tag);

        $this->assertSame([$this->app->basePath('stubs/architecture')], array_values($paths), $tag);
    }
});

test('it adds no configuration or bindings', function () {
    $this->assertNull(config('pharaonic.architecture'));
    $this->assertFalse($this->app->bound(GreetAction::class));
});

test('native mocking works through make', function () {
    $mock = $this->mock(GreetAction::class, function ($mock): void {
        $mock->shouldReceive('handle')->once()->with('Ahmed')->andReturn('mocked');
    });

    $this->assertSame($mock, GreetAction::make());
    $this->assertSame('mocked', GreetAction::make()->handle('Ahmed'));
});

test('actions add no transaction and native transactions work', function () {
    $this->app['config']->set('database.default', 'testing');
    $level = DB::transactionLevel();

    VoidAction::make()->handle();
    $this->assertSame($level, DB::transactionLevel());

    $inside = DB::transaction(fn (): int => DB::transactionLevel());
    $this->assertSame($level + 1, $inside);
});
