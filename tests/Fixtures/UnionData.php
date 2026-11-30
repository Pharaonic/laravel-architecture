<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class UnionData extends Data
{
    /**
     * @param  AddressData|ItemData|array<string, mixed>  $value
     */
    public function __construct(public AddressData|ItemData|array $value)
    {
    }
}
