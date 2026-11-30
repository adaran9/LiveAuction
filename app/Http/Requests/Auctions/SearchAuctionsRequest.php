<?php

namespace App\Http\Requests\Auctions;

use App\Enums\BodyType;
use App\Enums\Equipment;
use App\Enums\Fuel;
use App\Enums\Transmission;
use App\Interfaces\FeeServiceInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchAuctionsRequest extends FormRequest
{
    /** Multi-choice filters: a single value (old links) is accepted as a one-item list. */
    public const LISTS = ['fuel', 'transmission', 'body_type', 'country', 'equipment', 'focus'];

    public const FOCUS = ['buy_now', 'ending_today', 'no_bids', 'no_reserve'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (self::LISTS as $key) {
            if ($this->has($key) && ! is_array($this->input($key))) {
                $this->merge([$key => $this->filled($key) ? [$this->input($key)] : []]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:80'],
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
            'fuel' => ['nullable', 'array'],
            'fuel.*' => [Rule::enum(Fuel::class)],
            'transmission' => ['nullable', 'array'],
            'transmission.*' => [Rule::enum(Transmission::class)],
            'body_type' => ['nullable', 'array'],
            'body_type.*' => [Rule::enum(BodyType::class)],
            'country' => ['nullable', 'array'],
            'country.*' => [Rule::in(app(FeeServiceInterface::class)->countryCodes())],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => [Rule::enum(Equipment::class)],
            'focus' => ['nullable', 'array'],
            'focus.*' => [Rule::in(self::FOCUS)],
            'damage' => ['nullable', Rule::in(['none', 'any'])],
            'year_from' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'year_to' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'mileage_max' => ['nullable', 'integer', 'min:0'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:1'],
            'power_min' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'power_max' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'seats_min' => ['nullable', 'integer', 'min:1', 'max:9'],
            // Unknown sorts fall back to the default in the service.
            'sort' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Filters for the service: empty values dropped, numbers as int, prices in cents, power in kW.
     *
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $filters = array_filter($this->validated(), fn ($value) => $value !== null && $value !== '' && $value !== []);

        foreach (['year_from', 'year_to', 'mileage_max', 'price_min', 'price_max', 'power_min', 'power_max', 'seats_min'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] = (int) $filters[$key];
            }
        }

        foreach (['price_min', 'price_max'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] *= 100;
            }
        }

        // The UI speaks horsepower (as on the car page); the database stores kW. 1 hp = 0.7355 kW.
        if (isset($filters['power_min'])) {
            $filters['power_min'] = (int) floor($filters['power_min'] * 0.7355);
        }
        if (isset($filters['power_max'])) {
            $filters['power_max'] = (int) ceil($filters['power_max'] * 0.7355);
        }

        return $filters;
    }
}
