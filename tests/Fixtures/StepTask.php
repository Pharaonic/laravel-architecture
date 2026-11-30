<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Closure;
use Pharaonic\Laravel\Architecture\Task;

class StepTask extends Task
{
    public function __construct(public string $step = 'step')
    {
    }

    public function handle(mixed $payload, Closure $next, string ...$parameters): mixed
    {
        $step = $parameters === [] ? $this->step : implode(',', $parameters);

        if ($payload instanceof OrderContext) {
            $payload->steps[] = $step;

            return $next($payload);
        }

        return $next(array_merge((array) $payload, [$step]));
    }
}
