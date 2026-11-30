<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Attributes\Hidden;
use Pharaonic\Laravel\Architecture\Attributes\MapName;
use Pharaonic\Laravel\Architecture\Data;

class AccountData extends Data
{
    public function __construct(
        #[MapName('first_name')]
        public string $firstName,
        #[Hidden]
        public string $password,
        public float $score = 0.0,
        public ?AddressData $address = null,
    ) {
    }
}
