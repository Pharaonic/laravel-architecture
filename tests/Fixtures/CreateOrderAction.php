<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Pharaonic\Laravel\Architecture\Action;

/**
 * The Action of the README and Basic Usage example, returning what it would store.
 */
class CreateOrderAction extends Action
{
    /**
     * @return array{product: string, quantity: int}
     */
    public function handle(ProductOrderData $data): array
    {
        return ['product' => $data->product, 'quantity' => $data->quantity];
    }
}
