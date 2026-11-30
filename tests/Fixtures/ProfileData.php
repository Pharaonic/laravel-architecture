<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class ProfileData extends Data
{
    public function __construct(
        public string $name,
        public bool $active,
        public ?AddressData $address = null,
        public ?string $password = null,
    ) {
    }
}
