<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Data;

/**
 * The Data object of the README and Basic Usage example.
 */
class ProductOrderData extends Data
{
    public function __construct(public string $product, public int $quantity = 1)
    {
    }
}
