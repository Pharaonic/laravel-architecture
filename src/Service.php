<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture;

use Illuminate\Container\Container;

/**
 * A Business, Integration, or Boundary service. The category is a convention;
 * every service extends this class and defines its own public methods.
 */
abstract class Service
{
    /**
     * Resolve the service through the service container.
     *
     * @param  array<string, mixed>  $parameters  Constructor parameter overrides, by name.
     */
    public static function make(array $parameters = []): static
    {
        $instance = Container::getInstance()->make(static::class, $parameters);
        assert($instance instanceof static);

        return $instance;
    }
}
