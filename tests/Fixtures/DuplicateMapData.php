<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Attributes\MapName;
use Pharaonic\Laravel\Architecture\Data;

class DuplicateMapData extends Data
{
    public function __construct(
        #[MapName('b')]
        public string $a,
        public string $b,
    ) {
    }
}
