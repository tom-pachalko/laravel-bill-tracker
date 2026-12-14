<?php

namespace App\Http\Requests;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Filters\SubscriptionIndexFilters;
use App\Models\Subscription;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexSubscriptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to list subscriptions.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Subscription::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'currency' => ['nullable', Rule::enum(Currency::class)],
            'interval' => ['nullable', Rule::enum(SubscriptionInterval::class)],
            'due' => [
                'nullable',
                Rule::in([
                    SubscriptionIndexFilters::DUE_OVERDUE,
                    SubscriptionIndexFilters::DUE_NEXT_7,
                    SubscriptionIndexFilters::DUE_NEXT_30,
                ]),
            ],
            'tag' => ['nullable', 'integer'],
            'trashed' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Parsed index / export filters from the query string.
     */
    public function filters(): SubscriptionIndexFilters
    {
        return SubscriptionIndexFilters::fromValidated([
            ...$this->safe()->only(['q', 'currency', 'interval', 'due', 'tag']),
            'trashed' => $this->boolean('trashed'),
        ]);
    }
}
