<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture;

use BadMethodCallException;
use Illuminate\Container\Container;
use Illuminate\Pipeline\Pipeline;

/**
 * A complete application use case. Subclasses define a public handle() method
 * with the parameters and return type the use case needs.
 */
abstract class Action
{
    /**
     * Resolve the action through the service container.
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
     * @throws BadMethodCallException When the action defines no handle() method.
     */
    public function __invoke(mixed ...$arguments): mixed
    {
        if (! method_exists($this, 'handle')) {
            throw new BadMethodCallException(sprintf('[%s] must define a handle() method.', static::class));
        }

        return $this->handle(...$arguments);
    }

    /**
     * Send the payload through the tasks with Laravel's pipeline and return the result.
     *
     * @param  array<int, mixed>  $tasks  Pipe class names (with optional ":parameters"), instances, or closures.
     */
    protected function tasks(mixed $payload, array $tasks): mixed
    {
        $pipeline = Container::getInstance()->make(Pipeline::class);
        assert($pipeline instanceof Pipeline);

        return $pipeline->send($payload)->through($tasks)->thenReturn();
    }
}
