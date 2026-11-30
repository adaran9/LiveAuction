<?php

namespace App\Http\Requests\Auctions;

use App\Enums\BodyType;
use App\Enums\DamageSeverity;
use App\Enums\DamageType;
use App\Enums\DamageZone;
use App\Enums\Equipment;
use App\Enums\Fuel;
use App\Enums\Transmission;
use App\Interfaces\FeeServiceInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Prices arrive in whole dollars; auctionData() hands the service integer cents.
 */
class StoreAuctionRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'make' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'variant' => ['nullable', 'string', 'max:80'],
            'first_registration' => ['required', 'date', 'before_or_equal:today', 'after:1950-01-01'],
            'mileage_km' => ['required', 'integer', 'min:0', 'max:2000000'],
            'fuel' => ['required', Rule::enum(Fuel::class)],
            'transmission' => ['required', Rule::enum(Transmission::class)],
            'power_kw' => ['required', 'integer', 'min:1', 'max:2000'],
            'engine_cc' => ['nullable', 'integer', 'min:50', 'max:10000'],
            'body_type' => ['required', Rule::enum(BodyType::class)],
            'color' => ['required', 'string', 'max:30'],
            'doors' => ['required', 'integer', 'min:1', 'max:6'],
            'seats' => ['required', 'integer', 'min:1', 'max:9'],
            'vin' => ['nullable', 'string', 'size:17', 'alpha_num'],
            'location' => ['required', 'string', 'max:100'],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['distinct', Rule::enum(Equipment::class)],
            'damages' => ['nullable', 'array', 'max:30'],
            'damages.*.zone' => ['required', Rule::enum(DamageZone::class)],
            'damages.*.type' => ['required', Rule::enum(DamageType::class)],
            'damages.*.severity' => ['required', Rule::enum(DamageSeverity::class)],
            'damages.*.note' => ['nullable', 'string', 'max:200'],
            'country' => ['required', Rule::in(app(FeeServiceInterface::class)->countryCodes())],
            'damaged' => ['sometimes', 'boolean'],
            'starting_price' => ['required', 'integer', 'min:1', 'max:10000000'],
            'min_increment' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reserve_price' => ['nullable', 'integer', 'max:10000000', 'gte:starting_price'],
            'buy_now_price' => ['nullable', 'integer', 'max:10000000', 'gt:starting_price', ...($this->filled('reserve_price') ? ['gte:reserve_price'] : [])],
            'ends_at' => ['required', 'date', 'after:now', 'before_or_equal:'.now()->addDays(30)->toIso8601String()],
            'images' => ['required', 'array', 'min:1', 'max:12'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * Validated fields for the service, prices converted from whole dollars to cents.
     *
     * @return array<string, mixed>
     */
    public function auctionData(): array
    {
        $data = Arr::except($this->validated(), ['images', 'remove_images']);

        $data['starting_price'] = $this->integer('starting_price') * 100;
        $data['min_increment'] = $this->integer('min_increment') * 100;
        $data['reserve_price'] = $this->filled('reserve_price') ? $this->integer('reserve_price') * 100 : null;
        $data['buy_now_price'] = $this->filled('buy_now_price') ? $this->integer('buy_now_price') * 100 : null;
        $data['damaged'] = $this->boolean('damaged');
        $data['equipment'] = array_values((array) $this->input('equipment', []));
        $data['ends_at'] = Carbon::parse($this->string('ends_at')->toString())->utc();

        return $data;
    }

    /**
     * @return list<UploadedFile>
     */
    public function uploadedImages(): array
    {
        /** @var array<int, UploadedFile> $files */
        $files = $this->file('images', []);

        return array_values($files);
    }
}
