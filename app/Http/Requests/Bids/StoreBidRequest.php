<?php

namespace App\Http\Requests\Bids;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A bid in whole dollars; cents() hands the service integer cents.
 */
class StoreBidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Upper bound: bids can't be withdrawn, so a typo must not lock an auction.
        return [
            'amount' => ['required', 'integer', 'min:1', 'max:10000000'],
        ];
    }

    public function cents(): int
    {
        return $this->integer('amount') * 100;
    }
}
