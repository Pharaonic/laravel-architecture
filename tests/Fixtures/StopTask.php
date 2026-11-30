<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Closure;
use Pharaonic\Laravel\Architecture\Task;

class StopTask extends Task
{
    public function handle(mixed $payload, Closure $next): mixed
    {
        return 'stopped';
    }
}
