<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $trashed ? 'Trash' : 'Subscriptions' }}
            </h2>
            @unless ($trashed)
                <a
                    href="{{ route('subscriptions.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                >
                    Add subscription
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
                    <p class="font-medium">Import notes</p>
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
                        href="{{ route('subscriptions.index', array_filter(['tag' => $selectedTag?->id])) }}"
                        @class([
                            'underline',
                            'text-gray-900 font-medium' => ! $trashed,
                            'text-gray-600 hover:text-gray-900' => $trashed,
                        ])
                    >
                        Active
                    </a>
                    <a
                        href="{{ route('subscriptions.index', array_filter(['trashed' => 1, 'tag' => $selectedTag?->id])) }}"
                        @class([
                            'underline',
                            'text-gray-900 font-medium' => $trashed,
                            'text-gray-600 hover:text-gray-900' => ! $trashed,
                        ])
                    >
                        Trash
                    </a>

                    @unless ($trashed)
                        <span class="text-gray-300">|</span>
                        <a
                            href="{{ route('subscriptions.export') }}"
                            class="underline text-gray-800 hover:text-gray-600"
                        >
                            Export CSV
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
                                Import CSV
                            </button>
                        </form>
                    @endunless
                </div>
            </div>

            @if ($filterTags->isNotEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 text-sm text-gray-700 flex flex-wrap items-center gap-2">
                        <span class="text-gray-500">Filter by tag:</span>
                        <a
                            href="{{ route('subscriptions.index', array_filter(['trashed' => $trashed ? 1 : null])) }}"
                            @class([
                                'underline',
                                'text-gray-900 font-medium' => $selectedTag === null,
                                'text-gray-600 hover:text-gray-900' => $selectedTag !== null,
                            ])
                        >
                            All
                        </a>
                        @foreach ($filterTags as $filterTag)
                            <a
                                href="{{ route('subscriptions.index', array_filter(['tag' => $filterTag->id, 'trashed' => $trashed ? 1 : null])) }}"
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
                        @if ($selectedTag)
                            <p class="text-gray-600">
                                No {{ $trashed ? 'trashed ' : '' }}subscriptions with the tag
                                <span class="font-medium text-gray-800">{{ $selectedTag->name }}</span>.
                                <a
                                    href="{{ route('subscriptions.index', array_filter(['trashed' => $trashed ? 1 : null])) }}"
                                    class="underline text-gray-800 hover:text-gray-600"
                                >
                                    Clear filter
                                </a>.
                            </p>
                        @elseif ($trashed)
                            <p class="text-gray-600">Trash is empty.</p>
                        @else
                            <p class="text-gray-600">
                                You have no subscriptions yet.
                                <a href="{{ route('subscriptions.create') }}" class="underline text-gray-800 hover:text-gray-600">
                                    Add your first one
                                </a>.
                            </p>
                        @endif
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm text-left">
                                <thead class="border-b border-gray-200 text-gray-500">
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">Name</th>
                                        <th class="py-2 pr-4 font-medium">Amount</th>
                                        <th class="py-2 pr-4 font-medium">Interval</th>
                                        <th class="py-2 pr-4 font-medium">Next payment</th>
                                        <th class="py-2 pr-4 font-medium">Tags</th>
                                        <th class="py-2 font-medium text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($subscriptions as $subscription)
                                        <tr>
                                            <td class="py-3 pr-4 font-medium text-gray-900">{{ $subscription->name }}</td>
                                            <td class="py-3 pr-4">{{ $subscription->amount }} {{ $subscription->currency->value }}</td>
                                            <td class="py-3 pr-4 capitalize">{{ $subscription->interval->value }}</td>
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
                                                            Restore
                                                        </button>
                                                    </form>
                                                @else
                                                    <form
                                                        method="POST"
                                                        action="{{ route('subscriptions.payments.store', $subscription) }}"
                                                        class="inline"
                                                        onsubmit="return confirm('Mark this subscription as paid?');"
                                                    >
                                                        @csrf
                                                        <button type="submit" class="text-gray-800 hover:text-gray-600">
                                                            Mark paid
                                                        </button>
                                                    </form>
                                                    <a
                                                        href="{{ route('subscriptions.edit', $subscription) }}"
                                                        class="text-indigo-600 hover:text-indigo-500"
                                                    >
                                                        Edit
                                                    </a>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('subscriptions.destroy', $subscription) }}"
                                                        class="inline"
                                                        onsubmit="return confirm('Move this subscription to trash?');"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 hover:text-red-500">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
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
