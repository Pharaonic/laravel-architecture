<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Service;

class PricingService extends Service
{
    public function __construct(public Greeter $greeter, public float $rate = 1.0)
    {
    }

    public function price(float $amount): float
    {
        return $amount * $this->rate;
    }

    public function discount(float $amount, float $percent): float
    {
        return $amount - $amount * $percent / 100;
    }
}
