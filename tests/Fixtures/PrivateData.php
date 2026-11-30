<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class PrivateData extends Data
{
    public function __construct(public string $name, private string $token)
    {
    }

    public function token(): string
    {
        return $this->token;
    }
}
