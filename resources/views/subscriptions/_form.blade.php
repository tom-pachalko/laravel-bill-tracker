@php
    use App\Enums\SubscriptionInterval;

    /** @var \App\Models\Subscription|null $subscription */
    $subscription = $subscription ?? null;
@endphp

<div>
    <x-input-label for="name" value="Name" />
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
    <x-input-label for="amount" value="Amount (PLN)" />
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
    <x-input-label for="interval" value="Billing interval" />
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
                {{ ucfirst($interval->value) }}
            </option>
        @endforeach
    </select>
    <x-input-error class="mt-2" :messages="$errors->get('interval')" />
</div>

<div class="mt-4">
    <x-input-label for="next_payment_on" value="Next payment on" />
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
