<?php

namespace App\Http\Requests\Settings;

use App\Http\Requests\Payments\CardRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/** The card fields without a delivery country. */
class SaveCardRequest extends CardRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return Arr::except(parent::rules(), ['destination_country']);
    }
}
