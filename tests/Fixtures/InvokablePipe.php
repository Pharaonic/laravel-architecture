<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Closure;

final class InvokablePipe
{
    public function __invoke(mixed $payload, Closure $next): mixed
    {
        return $next(array_merge((array) $payload, ['invokable']));
    }
}
