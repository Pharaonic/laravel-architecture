<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture;

use Illuminate\Support\ServiceProvider;

final class ArchitectureServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            Console\ActionMakeCommand::class,
            Console\TaskMakeCommand::class,
            Console\ServiceMakeCommand::class,
            Console\DataMakeCommand::class,
            Console\ContextMakeCommand::class,
        ]);

        $this->publishes([
            __DIR__.'/../stubs' => $this->app->basePath('stubs/architecture'),
        ], ['pharaonic', 'laravel-architecture', 'pharaonic-stubs', 'architecture-stubs']);
    }
}
