@php
    use App\Enums\Currency;
    use App\Enums\SubscriptionInterval;

    /** @var \App\Models\Subscription|null $subscription */
    $subscription = $subscription ?? null;

    /** @var \Illuminate\Support\Collection<int, \App\Models\Tag> $availableTags */
    $availableTags = $availableTags ?? collect();

    $selectedTagIds = collect(old(
        'tags',
        $subscription !== null ? $subscription->tags->pluck('id')->all() : []
    ))->map(fn ($id) => (int) $id);
@endphp

<div>
    <x-input-label for="name" :value="__('Name')" />
    <x-text-input
        id="name"
        name="name"
        type="text"
        class="mt-1 block w-full"
        :value="old('name', $subscription?->name)"
        required
        autofocus
    />
    <x-input-error class="mt-2" :messages="$errors->get('name')" />
</div>

<div class="mt-4">
    <x-input-label for="amount" :value="__('Amount')" />
    <x-text-input
        id="amount"
        name="amount"
        type="number"
        step="0.01"
        min="0.01"
        class="mt-1 block w-full"
        :value="old('amount', $subscription?->amount)"
        required
    />
    <x-input-error class="mt-2" :messages="$errors->get('amount')" />
</div>

<div class="mt-4">
    <x-input-label for="currency" :value="__('Currency')" />
    <select
        id="currency"
        name="currency"
        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        required
    >
        @foreach (Currency::cases() as $currency)
            <option
                value="{{ $currency->value }}"
                @selected(old('currency', $subscription?->currency?->value ?? Currency::Pln->value) === $currency->value)
            >
                {{ $currency->value }}
            </option>
        @endforeach
    </select>
    <x-input-error class="mt-2" :messages="$errors->get('currency')" />
</div>

<div class="mt-4">
    <x-input-label for="interval" :value="__('Billing interval')" />
    <select
        id="interval"
        name="interval"
        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        required
    >
        @foreach (SubscriptionInterval::cases() as $interval)
            <option
                value="{{ $interval->value }}"
                @selected(old('interval', $subscription?->interval?->value) === $interval->value)
            >
                {{ __($interval->value) }}
            </option>
        @endforeach
    </select>
    <x-input-error class="mt-2" :messages="$errors->get('interval')" />
</div>

<div class="mt-4">
    <x-input-label for="next_payment_on" :value="__('Next payment on')" />
    <x-text-input
        id="next_payment_on"
        name="next_payment_on"
        type="date"
        class="mt-1 block w-full"
        :value="old('next_payment_on', $subscription?->next_payment_on?->format('Y-m-d'))"
        required
    />
    <x-input-error class="mt-2" :messages="$errors->get('next_payment_on')" />
</div>

<div class="mt-4">
    <x-input-label :value="__('Tags')" />
    @if ($availableTags->isEmpty())
        <p class="mt-1 text-sm text-gray-600">
            {{ __('No tags yet.') }}
            <a href="{{ route('tags.create') }}" class="underline text-gray-800 hover:text-gray-600">
                {{ __('Create a tag') }}
            </a>.
        </p>
    @else
        <div class="mt-2 space-y-2">
            @foreach ($availableTags as $tag)
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input
                        type="checkbox"
                        name="tags[]"
                        value="{{ $tag->id }}"
                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                        @checked($selectedTagIds->contains($tag->id))
                    >
                    <span>{{ $tag->name }}</span>
                </label>
            @endforeach
        </div>
    @endif
    <x-input-error class="mt-2" :messages="$errors->get('tags')" />
</div>
