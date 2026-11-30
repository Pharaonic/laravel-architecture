<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Illuminate\Support\Collection;
use Pharaonic\Laravel\Architecture\Attributes\DataCollection;
use Pharaonic\Laravel\Architecture\Data;

class OrderData extends Data
{
    /**
     * @param  array<array-key, ItemData>  $items
     * @param  Collection<array-key, ItemData>|null  $extras
     */
    public function __construct(
        #[DataCollection(ItemData::class)]
        public array $items,
        #[DataCollection(ItemData::class)]
        public ?Collection $extras = null,
    ) {
    }
}
