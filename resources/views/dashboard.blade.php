<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Dashboard') }}
            </h2>
            <a
                href="{{ route('subscriptions.create') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
                {{ __('Add subscription') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-sm text-gray-500">{{ __('Estimated monthly total') }}</p>
                            <p class="mt-1 text-2xl font-semibold text-gray-900">
                                {{ $monthlyTotal }} PLN
                            </p>
                            @if ($ratesAsOf)
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ __('Rates as of :date (NBP)', ['date' => $ratesAsOf->format('Y-m-d')]) }}
                                </p>
                            @endif
                        </div>
                        <div class="sm:text-right">
                            <p class="text-sm text-gray-500">{{ __('Subscriptions') }}</p>
                            <p class="mt-1 text-2xl font-semibold text-gray-900">
                                {{ $subscriptionCount }}
                            </p>
                            <a
                                href="{{ route('subscriptions.index') }}"
                                class="mt-2 inline-block text-sm text-indigo-600 hover:text-indigo-500"
                            >
                                {{ __('View all') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 space-y-4">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Upcoming payments') }}</h3>

                    @if ($upcomingSubscriptions->isEmpty())
                        <p class="text-gray-600">
                            @if ($subscriptionCount === 0)
                                {{ __('You have no subscriptions yet.') }}
                                <a href="{{ route('subscriptions.create') }}" class="underline text-gray-800 hover:text-gray-600">
                                    {{ __('Add your first one') }}
                                </a>.
                            @else
                                {{ __('No upcoming payments from today onward.') }}
                                <a href="{{ route('subscriptions.index') }}" class="underline text-gray-800 hover:text-gray-600">
                                    {{ __('Review subscriptions') }}
                                </a>.
                            @endif
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm text-left">
                                <thead class="border-b border-gray-200 text-gray-500">
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">{{ __('Name') }}</th>
                                        <th class="py-2 pr-4 font-medium">{{ __('Amount') }}</th>
                                        <th class="py-2 pr-4 font-medium">{{ __('Interval') }}</th>
                                        <th class="py-2 font-medium">{{ __('Next payment') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($upcomingSubscriptions as $subscription)
                                        <tr>
                                            <td class="py-3 pr-4 font-medium text-gray-900">
                                                <a
                                                    href="{{ route('subscriptions.edit', $subscription) }}"
                                                    class="text-indigo-600 hover:text-indigo-500"
                                                >
                                                    {{ $subscription->name }}
                                                </a>
                                            </td>
                                            <td class="py-3 pr-4">{{ $subscription->amount }} {{ $subscription->currency->value }}</td>
                                            <td class="py-3 pr-4">{{ __($subscription->interval->value) }}</td>
                                            <td class="py-3">{{ $subscription->next_payment_on->format('Y-m-d') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
