<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Pharaonic\Laravel\Architecture\ArchitectureServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * A copy of the Testbench skeleton the application runs on, for tests that write files.
     * Set it in beforeEach(), then call refreshApplication().
     */
    public ?string $applicationBase = null;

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

    protected function getBasePath()
    {
        return $this->applicationBase ?? parent::getBasePath();
    }
}
