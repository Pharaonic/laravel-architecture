<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\OrderController;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\ProductOrderData;

/**
 * The README and Basic Usage example, run with form input: every value arrives as a string.
 */
beforeEach(function () {
    Route::post('orders', [OrderController::class, 'store']);
});

test('the documented example accepts form input', function () {
    $this->post('orders', ['product' => 'Book', 'quantity' => '2'])
        ->assertOk()
        ->assertExactJson(['product' => 'Book', 'quantity' => 2]);
});

test('the documented example rejects invalid form input', function () {
    $this->postJson('orders', ['product' => 'Book', 'quantity' => 'two'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('quantity');
});

test('form strings are not coerced without the cast', function () {
    ProductOrderData::fromRequest(Request::create('orders', 'POST', ['product' => 'Book', 'quantity' => '2']));
})->throws(TypeError::class);
