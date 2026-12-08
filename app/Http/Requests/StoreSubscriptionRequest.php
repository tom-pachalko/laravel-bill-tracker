<?php

namespace App\Http\Requests;

use App\Enums\SubscriptionInterval;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Ownership/create ability is enforced in the controller via Policy.
     */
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
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'interval' => ['required', Rule::enum(SubscriptionInterval::class)],
            'next_payment_on' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * Validated input plus fixed MVP currency.
     *
     * @return array{name: string, amount: mixed, interval: mixed, next_payment_on: mixed, currency: string}
     */
    public function subscriptionAttributes(): array
    {
        return [
            ...$this->validated(),
            'currency' => 'PLN',
        ];
    }
}
