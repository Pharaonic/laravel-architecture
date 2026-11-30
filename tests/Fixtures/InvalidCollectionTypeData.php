<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Attributes\DataCollection;
use Pharaonic\Laravel\Architecture\Data;

class InvalidCollectionTypeData extends Data
{
    public function __construct(
        #[DataCollection(ItemData::class)]
        public string $items,
    ) {
    }
}
