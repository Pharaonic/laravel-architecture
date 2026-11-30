<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Context;

class OrderContext extends Context
{
    /**
     * @var array<int, string>
     */
    public array $steps = [];

    public float $total = 0;

    public function __construct(public string $customer)
    {
    }
}
