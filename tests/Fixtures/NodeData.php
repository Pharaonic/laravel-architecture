<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class NodeData extends Data
{
    public function __construct(
        public string $name,
        public ?self $child = null,
    ) {
    }
}
