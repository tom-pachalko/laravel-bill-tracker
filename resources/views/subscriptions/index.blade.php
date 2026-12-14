@php
    use App\Enums\Currency;
    use App\Enums\SubscriptionInterval;
    use App\Filters\SubscriptionIndexFilters;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $trashed ? __('Trash') : __('Subscriptions') }}
            </h2>
            @unless ($trashed)
                <a
                    href="{{ route('subscriptions.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                >
                    {{ __('Add subscription') }}
                </a>
            @endunless
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="bg-green-50 border border-green-200 text-green-800 rounded-md px-4 py-3 text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('import_errors'))
                <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-md px-4 py-3 text-sm space-y-1">
                    <p class="font-medium">{{ __('Import notes') }}</p>
                    <ul class="list-disc list-inside">
                        @foreach (session('import_errors') as $importError)
                            <li>{{ $importError }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-input-error class="mb-0" :messages="$errors->get('file')" />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-4 text-sm text-gray-700 flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('subscriptions.index', $filters->forActiveTab()->toQuery()) }}"
                        @class([
                            'underline',
                            'text-gray-900 font-medium' => ! $trashed,
                            'text-gray-600 hover:text-gray-900' => $trashed,
                        ])
                    >
                        {{ __('Active') }}
                    </a>
                    <a
                        href="{{ route('subscriptions.index', $filters->forTrashTab()->toQuery()) }}"
                        @class([
                            'underline',
                            'text-gray-900 font-medium' => $trashed,
                            'text-gray-600 hover:text-gray-900' => ! $trashed,
                        ])
                    >
                        {{ __('Trash') }}
                    </a>

                    @unless ($trashed)
                        <span class="text-gray-300">|</span>
                        <a
                            href="{{ route('subscriptions.export', $filters->forActiveExport()->toQuery()) }}"
                            class="underline text-gray-800 hover:text-gray-600"
                        >
                            {{ __('Export CSV') }}
                        </a>
                        <form
                            method="POST"
                            action="{{ route('subscriptions.import') }}"
                            enctype="multipart/form-data"
                            class="inline-flex flex-wrap items-center gap-2"
                        >
                            @csrf
                            <input
                                type="file"
                                name="file"
                                accept=".csv,text/csv,text/plain"
                                required
                                class="text-sm text-gray-600"
                            >
                            <button
                                type="submit"
                                class="underline text-gray-800 hover:text-gray-600"
                            >
                                {{ __('Import CSV') }}
                            </button>
                        </form>
                    @endunless
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <form
                    method="GET"
                    action="{{ route('subscriptions.index') }}"
                    class="p-4 text-sm text-gray-700 space-y-3"
                >
                    @if ($trashed)
                        <input type="hidden" name="trashed" value="1">
                    @endif
                    @if ($filters->tagId)
                        <input type="hidden" name="tag" value="{{ $filters->tagId }}">
                    @endif

                    <div class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[12rem] flex-1">
                            <x-input-label for="q" :value="__('Search')" />
                            <x-text-input
                                id="q"
                                name="q"
                                type="search"
                                class="mt-1 block w-full"
                                :value="old('q', $filters->q)"
                                :placeholder="__('Name')"
                            />
                        </div>

                        <div class="w-36">
                            <x-input-label for="currency" :value="__('Currency')" />
                            <select
                                id="currency"
                                name="currency"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Any') }}</option>
                                @foreach (Currency::cases() as $currency)
                                    <option
                                        value="{{ $currency->value }}"
                                        @selected(old('currency', $filters->currency?->value) === $currency->value)
                                    >
                                        {{ $currency->value }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="w-40">
                            <x-input-label for="interval" :value="__('Interval')" />
                            <select
                                id="interval"
                                name="interval"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Any') }}</option>
                                @foreach (SubscriptionInterval::cases() as $interval)
                                    <option
                                        value="{{ $interval->value }}"
                                        @selected(old('interval', $filters->interval?->value) === $interval->value)
                                    >
                                        {{ __($interval->value) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="w-44">
                            <x-input-label for="due" :value="__('Due')" />
                            <select
                                id="due"
                                name="due"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                            >
                                <option value="">{{ __('Any') }}</option>
                                <option
                                    value="{{ SubscriptionIndexFilters::DUE_OVERDUE }}"
                                    @selected(old('due', $filters->due) === SubscriptionIndexFilters::DUE_OVERDUE)
                                >
                                    {{ __('Overdue') }}
                                </option>
                                <option
                                    value="{{ SubscriptionIndexFilters::DUE_NEXT_7 }}"
                                    @selected(old('due', $filters->due) === SubscriptionIndexFilters::DUE_NEXT_7)
                                >
                                    {{ __('Next 7 days') }}
                                </option>
                                <option
                                    value="{{ SubscriptionIndexFilters::DUE_NEXT_30 }}"
                                    @selected(old('due', $filters->due) === SubscriptionIndexFilters::DUE_NEXT_30)
                                >
                                    {{ __('Next 30 days') }}
                                </option>
                            </select>
                        </div>

                        <div class="flex items-center gap-3 pb-1">
                            <x-primary-button type="submit">
                                {{ __('Filter') }}
                            </x-primary-button>
                            @if ($filters->hasListFilters())
                                <a
                                    href="{{ route('subscriptions.index', $filters->withoutListFilters()->toQuery()) }}"
                                    class="underline text-gray-800 hover:text-gray-600"
                                >
                                    {{ __('Clear') }}
                                </a>
                            @endif
                        </div>
                    </div>

                    <x-input-error :messages="$errors->get('q')" />
                    <x-input-error :messages="$errors->get('currency')" />
                    <x-input-error :messages="$errors->get('interval')" />
                    <x-input-error :messages="$errors->get('due')" />
                    <x-input-error :messages="$errors->get('tag')" />
                </form>
            </div>

            @if ($filterTags->isNotEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 text-sm text-gray-700 flex flex-wrap items-center gap-2">
                        <span class="text-gray-500">{{ __('Filter by tag:') }}</span>
                        <a
                            href="{{ route('subscriptions.index', $filters->withTag(null)->toQuery()) }}"
                            @class([
                                'underline',
                                'text-gray-900 font-medium' => $selectedTag === null && $filters->tagId === null,
                                'text-gray-600 hover:text-gray-900' => $selectedTag !== null || $filters->tagId !== null,
                            ])
                        >
                            {{ __('All') }}
                        </a>
                        @foreach ($filterTags as $filterTag)
                            <a
                                href="{{ route('subscriptions.index', $filters->withTag($filterTag->id)->toQuery()) }}"
                                @class([
                                    'underline',
                                    'text-gray-900 font-medium' => $selectedTag?->is($filterTag),
                                    'text-gray-600 hover:text-gray-900' => ! $selectedTag?->is($filterTag),
                                ])
                            >
                                {{ $filterTag->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if ($subscriptions->isEmpty())
                        @if ($filters->hasListFilters())
                            <p class="text-gray-600">
                                {{ $trashed
                                    ? __('No trashed subscriptions match these filters.')
                                    : __('No subscriptions match these filters.') }}
                                <a
                                    href="{{ route('subscriptions.index', $filters->withoutListFilters()->toQuery()) }}"
                                    class="underline text-gray-800 hover:text-gray-600"
                                >
                                    {{ __('Clear filters') }}
                                </a>.
                            </p>
                        @elseif ($trashed)
                            <p class="text-gray-600">{{ __('Trash is empty.') }}</p>
                        @else
                            <p class="text-gray-600">
                                {{ __('You have no subscriptions yet.') }}
                                <a href="{{ route('subscriptions.create') }}" class="underline text-gray-800 hover:text-gray-600">
                                    {{ __('Add your first one') }}
                                </a>.
                            </p>
                        @endif
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm text-left">
                                <thead class="border-b border-gray-200 text-gray-500">
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">{{ __('Name') }}</th>
                                        <th class="py-2 pr-4 font-medium">{{ __('Amount') }}</th>
                                        <th class="py-2 pr-4 font-medium">{{ __('Interval') }}</th>
                                        <th class="py-2 pr-4 font-medium">{{ __('Next payment') }}</th>
                                        <th class="py-2 pr-4 font-medium">{{ __('Tags') }}</th>
                                        <th class="py-2 font-medium text-right">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($subscriptions as $subscription)
                                        <tr>
                                            <td class="py-3 pr-4 font-medium text-gray-900">{{ $subscription->name }}</td>
                                            <td class="py-3 pr-4">{{ $subscription->amount }} {{ $subscription->currency->value }}</td>
                                            <td class="py-3 pr-4">{{ __($subscription->interval->value) }}</td>
                                            <td class="py-3 pr-4">{{ $subscription->next_payment_on->format('Y-m-d') }}</td>
                                            <td class="py-3 pr-4">
                                                @if ($subscription->tags->isEmpty())
                                                    <span class="text-gray-400">—</span>
                                                @else
                                                    <div class="flex flex-wrap gap-1">
                                                        @foreach ($subscription->tags as $tag)
                                                            <span class="inline-block rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-700">
                                                                {{ $tag->name }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-3 text-right space-x-3">
                                                @if ($trashed)
                                                    <form
                                                        method="POST"
                                                        action="{{ route('subscriptions.restore', $subscription) }}"
                                                        class="inline"
                                                    >
                                                        @csrf
                                                        <button type="submit" class="text-indigo-600 hover:text-indigo-500">
                                                            {{ __('Restore') }}
                                                        </button>
                                                    </form>
                                                @else
                                                    <form
                                                        method="POST"
                                                        action="{{ route('subscriptions.payments.store', $subscription) }}"
                                                        class="inline"
                                                        data-confirm="{{ __('Mark this subscription as paid?') }}"
                                                        onsubmit="return confirm(this.dataset.confirm);"
                                                    >
                                                        @csrf
                                                        <button type="submit" class="text-gray-800 hover:text-gray-600">
                                                            {{ __('Mark paid') }}
                                                        </button>
                                                    </form>
                                                    <a
                                                        href="{{ route('subscriptions.edit', $subscription) }}"
                                                        class="text-indigo-600 hover:text-indigo-500"
                                                    >
                                                        {{ __('Edit') }}
                                                    </a>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('subscriptions.destroy', $subscription) }}"
                                                        class="inline"
                                                        data-confirm="{{ __('Move this subscription to trash?') }}"
                                                        onsubmit="return confirm(this.dataset.confirm);"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 hover:text-red-500">
                                                            {{ __('Delete') }}
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($subscriptions->hasPages())
                            <div class="mt-6">
                                {{ $subscriptions->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
