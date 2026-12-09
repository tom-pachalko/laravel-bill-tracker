<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit tag
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('tags.update', $tag) }}" class="max-w-xl space-y-6">
                        @csrf
                        @method('PUT')

                        @include('tags._form', ['tag' => $tag])

                        <div class="flex items-center gap-4">
                            <x-primary-button>Update</x-primary-button>
                            <a href="{{ route('tags.index') }}" class="text-sm text-gray-600 hover:text-gray-900 underline">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 max-w-xl">
                    <h3 class="text-lg font-medium text-gray-900">Delete tag</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        Permanently remove this tag. It will be detached from any subscriptions.
                    </p>
                    <form
                        method="POST"
                        action="{{ route('tags.destroy', $tag) }}"
                        class="mt-4"
                        onsubmit="return confirm('Delete this tag?');"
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
