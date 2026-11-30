<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Action;

class VoidAction extends Action
{
    public int $calls = 0;

    public function handle(): void
    {
        $this->calls++;
    }
}
