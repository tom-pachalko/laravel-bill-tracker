<?php

namespace App\Http\Requests;

use App\Enums\Currency;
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
            'currency' => ['required', Rule::enum(Currency::class)],
            'interval' => ['required', Rule::enum(SubscriptionInterval::class)],
            'next_payment_on' => ['required', 'date', 'after_or_equal:today'],
            'tags' => ['nullable', 'array'],
            'tags.*' => [
                'integer',
                Rule::exists('tags', 'id')->where(
                    fn ($query) => $query->where('user_id', $this->user()->id)
                ),
            ],
        ];
    }

    /**
     * Validated subscription fields ready for persistence.
     *
     * @return array{name: string, amount: mixed, currency: mixed, interval: mixed, next_payment_on: mixed}
     */
    public function subscriptionAttributes(): array
    {
        return $this->safe()->only(['name', 'amount', 'currency', 'interval', 'next_payment_on']);
    }

    /**
     * @return list<int>
     */
    public function tagIds(): array
    {
        /** @var list<int> $tagIds */
        $tagIds = $this->validated('tags', []);

        return array_map('intval', $tagIds);
    }
}
