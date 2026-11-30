<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Console;

/**
 * @internal
 */
final class ActionMakeCommand extends GeneratorCommand
{
    /**
     * @var string
     */
    protected $signature = 'make:action {name : The class name, e.g. Orders/CreateOrder}
        {--path= : The destination directory, relative to the base path}
        {--force : Overwrite the class if it exists}';

    /**
     * @var string
     */
    protected $description = 'Create a new action class';

    protected function suffix(): string
    {
        return 'Action';
    }

    protected function directory(): string
    {
        return 'Actions';
    }

    protected function stub(): string
    {
        return 'action.stub';
    }
}
