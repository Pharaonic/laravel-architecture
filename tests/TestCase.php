<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Pharaonic\Laravel\Architecture\ArchitectureServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * A copy of the Testbench skeleton the application runs on, for tests that write files.
     * Set it in beforeEach(), then call refreshApplication(); reset it in afterEach().
     */
    public static ?string $applicationBase = null;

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

    /**
     * The base path on Testbench 6.22 and later.
     */
    public static function applicationBasePath()
    {
        return static::$applicationBase ?? parent::applicationBasePath();
    }

    /**
     * The base path when Testbench asks for it through the instance method,
     * which older releases only have and Testbench 10.0 still calls.
     */
    protected function getBasePath()
    {
        if (static::$applicationBase !== null) {
            return static::$applicationBase;
        }

        return method_exists(Orchestra::class, 'applicationBasePath') ? parent::applicationBasePath() : parent::getBasePath();
    }
}
