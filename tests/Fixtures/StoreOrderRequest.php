<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The FormRequest of the README and Basic Usage example.
 */
class StoreOrderRequest extends FormRequest
{
    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'product' => 'required|string',
            'quantity' => 'required|integer|min:1',
        ];
    }
}
