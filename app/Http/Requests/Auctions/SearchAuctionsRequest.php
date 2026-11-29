<?php

namespace App\Http\Requests\Auctions;

use App\Enums\BodyType;
use App\Enums\Fuel;
use App\Enums\Transmission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Catalogue filters from the query string. price_max arrives in whole dollars.
 */
class SearchAuctionsRequest extends FormRequest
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
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
            'fuel' => ['nullable', Rule::enum(Fuel::class)],
            'transmission' => ['nullable', Rule::enum(Transmission::class)],
            'body_type' => ['nullable', Rule::enum(BodyType::class)],
            'year_from' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'year_to' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'mileage_max' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:1'],
            // Unknown sorts fall back to the default in the service.
            'sort' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Filters for the service: empty values dropped, numbers as int, price_max in cents.
     *
     * @return array{make?: string, model?: string, fuel?: string, transmission?: string, body_type?: string, year_from?: int, year_to?: int, mileage_max?: int, price_max?: int, sort?: string}
     */
    public function filters(): array
    {
        $filters = array_filter($this->validated(), fn ($value) => $value !== null && $value !== '');

        foreach (['year_from', 'year_to', 'mileage_max', 'price_max'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] = (int) $filters[$key];
            }
        }

        if (isset($filters['price_max'])) {
            $filters['price_max'] *= 100;
        }

        /** @var array{make?: string, model?: string, fuel?: string, transmission?: string, body_type?: string, year_from?: int, year_to?: int, mileage_max?: int, price_max?: int, sort?: string} $filters */
        return $filters;
    }
}
