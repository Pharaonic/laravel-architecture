<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Attributes\MapName;
use Pharaonic\Laravel\Architecture\Data;

class EmptyMapData extends Data
{
    public function __construct(#[MapName('')] public string $name)
    {
    }
}
