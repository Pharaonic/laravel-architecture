<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture;

use BadMethodCallException;
use Illuminate\Container\Container;

/**
 * A focused, reusable operation. Subclasses define a public handle() method;
 * a pipeline task takes handle(mixed $payload, Closure $next).
 */
abstract class Task
{
    /**
     * Resolve the task through the service container.
     *
     * @param  array<string, mixed>  $parameters  Constructor parameter overrides, by name.
     */
    public static function make(array $parameters = []): static
    {
        $instance = Container::getInstance()->make(static::class, $parameters);
        assert($instance instanceof static);

        return $instance;
    }

    /**
     * Forward the arguments to handle() and return its result.
     *
     * @throws BadMethodCallException When the task defines no handle() method.
     */
    public function __invoke(mixed ...$arguments): mixed
    {
        if (! method_exists($this, 'handle')) {
            throw new BadMethodCallException(sprintf('[%s] must define a handle() method.', static::class));
        }

        return $this->handle(...$arguments);
    }
}
