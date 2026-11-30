<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Pharaonic\Laravel\Architecture\ArchitectureServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ArchitectureServiceProvider::class,
        ];
    }
}
