<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class UserData extends Data
{
    public function __construct(
        public string $name,
        public string $email,
        public bool $active = true,
    ) {
    }
}
