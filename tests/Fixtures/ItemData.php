<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class ItemData extends Data
{
    public function __construct(
        public string $sku,
        public int $quantity = 1,
    ) {
    }
}
