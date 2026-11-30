<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class UnreadableData extends Data
{
    public string $label;

    public function __construct(string $name)
    {
        $this->label = strtoupper($name);
    }
}
