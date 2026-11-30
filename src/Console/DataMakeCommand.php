<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Console;

/**
 * @internal
 */
final class DataMakeCommand extends GeneratorCommand
{
    /**
     * @var string
     */
    protected $signature = 'make:data {name : The class name, e.g. Orders/Order}
        {--path= : The destination directory, relative to the base path}
        {--force : Overwrite the class if it exists}';

    /**
     * @var string
     */
    protected $description = 'Create a new data class';

    protected function suffix(): string
    {
        return 'Data';
    }

    protected function directory(): string
    {
        return 'Data';
    }

    protected function stub(): string
    {
        return 'data.stub';
    }
}
