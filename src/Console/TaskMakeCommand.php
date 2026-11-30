<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Console;

/**
 * @internal
 */
final class TaskMakeCommand extends GeneratorCommand
{
    /**
     * @var string
     */
    protected $signature = 'make:task {name : The class name, e.g. Orders/CalculateTotal}
        {--path= : The destination directory, relative to the base path}
        {--force : Overwrite the class if it exists}
        {--pipeline : Create a pipeline task, handle(mixed $payload, Closure $next)}';

    /**
     * @var string
     */
    protected $description = 'Create a new task class';

    protected function suffix(): string
    {
        return 'Task';
    }

    protected function directory(): string
    {
        return 'Tasks';
    }

    protected function stub(): string
    {
        return $this->option('pipeline') ? 'task.pipeline.stub' : 'task.stub';
    }
}
