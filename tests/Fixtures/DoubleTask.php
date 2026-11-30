<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Task;

class DoubleTask extends Task
{
    public function handle(int $number): int
    {
        return $number * 2;
    }
}
