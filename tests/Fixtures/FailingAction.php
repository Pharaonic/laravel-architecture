<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Action;
use RuntimeException;

class FailingAction extends Action
{
    public function handle(): void
    {
        throw new RuntimeException('Failed.');
    }
}
