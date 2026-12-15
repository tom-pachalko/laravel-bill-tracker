<?php

namespace App\Listeners;

use App\Events\PaymentReminderRequested;
use App\Notifications\PaymentReminderNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendPaymentReminderMail implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Send the payment reminder digest for the requested user.
     */
    public function handle(PaymentReminderRequested $event): void
    {
        $event->user->notify(new PaymentReminderNotification(
            $event->user,
            $event->subscriptions,
        ));
    }
}
