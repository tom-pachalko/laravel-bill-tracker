<?php

namespace App\Console\Commands;

use App\Mail\PaymentReminderMail;
use App\Models\Subscription;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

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
        $mailedUsers = 0;

        foreach ($grouped as $userSubscriptions) {
            $user = $userSubscriptions->first()->user;

            Mail::to($user)->send(new PaymentReminderMail($user, $userSubscriptions));
            $mailedUsers++;
        }

        $this->info(sprintf(
            'Sent payment reminders to %d user(s) covering %d subscription(s).',
            $mailedUsers,
            $subscriptions->count(),
        ));

        return self::SUCCESS;
    }
}
