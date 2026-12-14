<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Tags') }}
            </h2>
            <a
                href="{{ route('tags.create') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
            >
                {{ __('Add tag') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="bg-green-50 border border-green-200 text-green-800 rounded-md px-4 py-3 text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if ($tags->isEmpty())
                        <p class="text-gray-600">
                            {{ __('You have no tags yet.') }}
                            <a href="{{ route('tags.create') }}" class="underline text-gray-800 hover:text-gray-600">
                                {{ __('Add your first one') }}
                            </a>.
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm text-left">
                                <thead class="border-b border-gray-200 text-gray-500">
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">{{ __('Name') }}</th>
                                        <th class="py-2 pr-4 font-medium">{{ __('Subscriptions') }}</th>
                                        <th class="py-2 font-medium text-right">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($tags as $tag)
                                        <tr>
                                            <td class="py-3 pr-4 font-medium text-gray-900">{{ $tag->name }}</td>
                                            <td class="py-3 pr-4">{{ $tag->subscriptions_count }}</td>
                                            <td class="py-3 text-right space-x-3">
                                                <a
                                                    href="{{ route('tags.edit', $tag) }}"
                                                    class="text-indigo-600 hover:text-indigo-500"
                                                >
                                                    {{ __('Edit') }}
                                                </a>
                                                <form
                                                    method="POST"
                                                    action="{{ route('tags.destroy', $tag) }}"
                                                    class="inline"
                                                    data-confirm="{{ __('Delete this tag?') }}"
                                                    onsubmit="return confirm(this.dataset.confirm);"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-500">
                                                        {{ __('Delete') }}
                                                    </button>
                                                </form>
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
