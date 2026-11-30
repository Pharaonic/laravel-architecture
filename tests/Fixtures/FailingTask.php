<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Closure;
use LogicException;
use Pharaonic\Laravel\Architecture\Task;

class FailingTask extends Task
{
    public function handle(mixed $payload, Closure $next): mixed
    {
        throw new LogicException('Task failed.');
    }
}
