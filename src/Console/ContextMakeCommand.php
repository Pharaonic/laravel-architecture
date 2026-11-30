<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Console;

/**
 * @internal
 */
final class ContextMakeCommand extends GeneratorCommand
{
    /**
     * @var string
     */
    protected $signature = 'make:context {name : The class name, e.g. Orders/Order}
        {--path= : The destination directory, relative to the base path}
        {--force : Overwrite the class if it exists}';

    /**
     * @var string
     */
    protected $description = 'Create a new context class';

    protected function suffix(): string
    {
        return 'Context';
    }

    protected function directory(): string
    {
        return 'Contexts';
    }

    protected function stub(): string
    {
        return 'context.stub';
    }
}
