<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class MixedData extends Data
{
    public function __construct(public mixed $value = null)
    {
    }
}
