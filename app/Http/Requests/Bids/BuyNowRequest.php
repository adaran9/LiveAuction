<?php

namespace App\Http\Requests\Bids;

use App\Http\Requests\Payments\CardRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class BuyNowRequest extends CardRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // `price` is the buy-now price the buyer saw at checkout (whole dollars).
        return [...parent::rules(), 'price' => ['required', 'integer', 'min:1']];
    }

    public function expectedCents(): int
    {
        return $this->integer('price') * 100;
    }
}
