<?php

namespace App\Http\Requests\Auctions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LowerReserveRequest extends FormRequest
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
        // Empty = remove the reserve. Whole dollars.
        return ['reserve_price' => ['nullable', 'integer', 'min:1', 'max:10000000']];
    }

    public function cents(): ?int
    {
        return $this->filled('reserve_price') ? $this->integer('reserve_price') * 100 : null;
    }
}
