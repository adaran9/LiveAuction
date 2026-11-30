<?php

namespace App\Http\Requests\Payments;

use App\Models\Dispute;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisputeRequest extends FormRequest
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
        return [
            'reason' => ['required', Rule::in(Dispute::REASONS)],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }
}
