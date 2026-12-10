<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionCsvExporter
{
    /**
     * @var list<string>
     */
    public const HEADERS = [
        'name',
        'amount',
        'currency',
        'interval',
        'next_payment_on',
        'tags',
    ];

    /**
     * Stream active subscriptions for the user as a CSV download.
     */
    public function download(User $user): StreamedResponse
    {
        $filename = 'subscriptions-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($user): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, self::HEADERS);

            $user->subscriptions()
                ->with('tags')
                ->orderBy('name')
                ->orderBy('id')
                ->each(function (Subscription $subscription) use ($handle): void {
                    fputcsv($handle, [
                        $subscription->name,
                        $subscription->amount,
                        $subscription->currency->value,
                        $subscription->interval->value,
                        $subscription->next_payment_on->format('Y-m-d'),
                        $subscription->tags->sortBy('name')->pluck('name')->implode('|'),
                    ]);
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
