<?php

namespace App\Http\Requests\Auctions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreOfferRequest extends FormRequest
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
        return ['amount' => ['required', 'integer', 'min:1', 'max:10000000']];
    }

    public function cents(): int
    {
        return $this->integer('amount') * 100;
    }
}
