<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/**
 * The controller of the README and Basic Usage example; it returns JSON instead of redirecting.
 */
class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, CreateOrderAction $createOrder): JsonResponse
    {
        /** @var array{product: string, quantity: string|int} $validated */
        $validated = $request->validated();

        $order = $createOrder(ProductOrderData::fromArray([
            'product' => $validated['product'],
            'quantity' => (int) $validated['quantity'],
        ]));

        return new JsonResponse($order);
    }
}
