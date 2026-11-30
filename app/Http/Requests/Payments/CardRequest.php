<?php

namespace App\Http\Requests\Payments;

use App\Interfaces\FeeServiceInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Simulated card form plus the delivery country (it decides VAT and transport). The number only decides approve/decline; it is never stored,
 * and bootstrap/app.php keeps card_number and cvc out of the flashed old input.
 */
class CardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'card_number' => preg_replace('/\D/', '', (string) $this->input('card_number')),
            'expiry' => str_replace(' ', '', (string) $this->input('expiry')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'card_number' => ['required', 'digits_between:13,19'],
            'expiry' => ['required', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/'],
            'cvc' => ['required', 'digits_between:3,4'],
            'destination_country' => ['required', Rule::in(app(FeeServiceInterface::class)->countryCodes())],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $expiry = (string) $this->input('expiry');
            if ($validator->errors()->has('expiry') || ! preg_match('/^(\d{2})\/(\d{2})$/', $expiry, $m)) {
                return;
            }

            // A card is valid until the end of its expiry month.
            if (now()->greaterThan(now()->setDate(2000 + (int) $m[2], (int) $m[1], 1)->endOfMonth())) {
                $validator->errors()->add('expiry', __('This card has expired.'));
            }
        }];
    }

    public function destination(): string
    {
        return (string) $this->input('destination_country');
    }

    public function cardNumber(): string
    {
        return (string) $this->input('card_number');
    }
}
