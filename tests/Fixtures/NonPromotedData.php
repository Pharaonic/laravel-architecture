<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Attributes\MapName;
use Pharaonic\Laravel\Architecture\Data;

class NonPromotedData extends Data
{
    public string $name;

    public function __construct(#[MapName('full_name')] string $name)
    {
        $this->name = $name;
    }
}
