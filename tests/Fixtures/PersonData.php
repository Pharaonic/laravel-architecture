<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class PersonData extends Data
{
    public function __construct(
        public string $name,
        public AddressData $address,
        public ?AddressData $billing = null,
    ) {
    }
}
