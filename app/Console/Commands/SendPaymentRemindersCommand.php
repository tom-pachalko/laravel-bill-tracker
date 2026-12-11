<?php

namespace App\Console\Commands;

use App\Events\PaymentReminderRequested;
use App\Models\Subscription;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('subscriptions:send-payment-reminders')]
#[Description('Email users about subscription payments due tomorrow')]
class SendPaymentRemindersCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $subscriptions = Subscription::query()
            ->with('user')
            ->whereDate('next_payment_on', Carbon::tomorrow())
            ->orderBy('name')
            ->get();

        if ($subscriptions->isEmpty()) {
            $this->info('No subscription payments due tomorrow.');

            return self::SUCCESS;
        }

        $grouped = $subscriptions->groupBy('user_id');
        $dispatchedUsers = 0;

        foreach ($grouped as $userSubscriptions) {
            $user = $userSubscriptions->first()->user;

            PaymentReminderRequested::dispatch($user, $userSubscriptions);
            $dispatchedUsers++;
        }

        $this->info(sprintf(
            'Dispatched payment reminders for %d user(s) covering %d subscription(s).',
            $dispatchedUsers,
            $subscriptions->count(),
        ));

        return self::SUCCESS;
    }
}
