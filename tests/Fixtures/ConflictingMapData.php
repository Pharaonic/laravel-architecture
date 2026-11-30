<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Attributes\MapName;
use Pharaonic\Laravel\Architecture\Data;

class ConflictingMapData extends Data
{
    #[MapName('x')]
    public string $name;

    public function __construct(#[MapName('y')] string $name)
    {
        $this->name = $name;
    }
}
