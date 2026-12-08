<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit subscription
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('subscriptions.update', $subscription) }}" class="max-w-xl space-y-6">
                        @csrf
                        @method('PUT')

                        @include('subscriptions._form', ['subscription' => $subscription])

                        <div class="flex items-center gap-4">
                            <x-primary-button>Update</x-primary-button>
                            <a href="{{ route('subscriptions.index') }}" class="text-sm text-gray-600 hover:text-gray-900 underline">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 max-w-xl">
                    <h3 class="text-lg font-medium text-gray-900">Delete subscription</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        Permanently remove this subscription. This action cannot be undone.
                    </p>
                    <form
                        method="POST"
                        action="{{ route('subscriptions.destroy', $subscription) }}"
                        class="mt-4"
                        onsubmit="return confirm('Delete this subscription?');"
                    >
                        @csrf
                        @method('DELETE')
                        <x-danger-button>Delete</x-danger-button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
