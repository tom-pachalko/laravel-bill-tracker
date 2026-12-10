<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit subscription
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-50 border border-green-200 text-green-800 rounded-md px-4 py-3 text-sm">
                    {{ session('status') }}
                </div>
            @endif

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
                <div class="p-6 text-gray-900 max-w-xl space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Mark paid</h3>
                            <p class="mt-1 text-sm text-gray-600">
                                Record payment for the current due date and catch up overdue periods.
                            </p>
                        </div>
                        <form
                            method="POST"
                            action="{{ route('subscriptions.payments.store', $subscription) }}"
                            onsubmit="return confirm('Mark this subscription as paid?');"
                        >
                            @csrf
                            <x-primary-button>Mark paid</x-primary-button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-medium text-gray-900">Payment history</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        Payments recorded for this subscription, newest first.
                    </p>

                    @if ($subscription->payments->isEmpty())
                        <p class="mt-4 text-sm text-gray-600">No payments recorded yet.</p>
                    @else
                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full text-sm text-left">
                                <thead class="border-b border-gray-200 text-gray-500">
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">Covers</th>
                                        <th class="py-2 pr-4 font-medium">Paid on</th>
                                        <th class="py-2 font-medium">Amount</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($subscription->payments as $payment)
                                        <tr>
                                            <td class="py-3 pr-4">{{ $payment->covers_on->format('Y-m-d') }}</td>
                                            <td class="py-3 pr-4">{{ $payment->paid_on->format('Y-m-d') }}</td>
                                            <td class="py-3">{{ $payment->amount }} {{ $payment->currency }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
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
                        onsubmit="return confirm('Move this subscription to trash?');"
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
