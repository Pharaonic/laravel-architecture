<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\OrderController;
use Pharaonic\Laravel\Architecture\Tests\Fixtures\ProductOrderData;
use Pharaonic\Laravel\Architecture\Tests\TestCase;
use TypeError;

/**
 * The README and Basic Usage example, run with form input: every value arrives as a string.
 */
final class DocumentedExampleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::post('orders', [OrderController::class, 'store']);
    }

    public function test_the_documented_example_accepts_form_input(): void
    {
        $this->post('orders', ['product' => 'Book', 'quantity' => '2'])
            ->assertOk()
            ->assertExactJson(['product' => 'Book', 'quantity' => 2]);
    }

    public function test_the_documented_example_rejects_invalid_form_input(): void
    {
        $this->postJson('orders', ['product' => 'Book', 'quantity' => 'two'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantity');
    }

    public function test_form_strings_are_not_coerced_without_the_cast(): void
    {
        $this->expectException(TypeError::class);

        ProductOrderData::fromRequest(Request::create('orders', 'POST', ['product' => 'Book', 'quantity' => '2']));
    }
}
