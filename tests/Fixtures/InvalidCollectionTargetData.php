<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Attributes\DataCollection;
use Pharaonic\Laravel\Architecture\Data;

class InvalidCollectionTargetData extends Data
{
    /**
     * @param  array<int, mixed>  $items
     */
    public function __construct(
        #[DataCollection(\stdClass::class)]
        public array $items,
    ) {
    }
}
