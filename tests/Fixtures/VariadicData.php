<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

class VariadicData extends Data
{
    /**
     * @var array<int, string>
     */
    public array $tags;

    public function __construct(string ...$tags)
    {
        $this->tags = $tags;
    }
}
