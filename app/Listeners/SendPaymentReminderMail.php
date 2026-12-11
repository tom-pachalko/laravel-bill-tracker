<?php

namespace App\Listeners;

use App\Events\PaymentReminderRequested;
use App\Mail\PaymentReminderMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class SendPaymentReminderMail implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Send the payment reminder digest for the requested user.
     */
    public function handle(PaymentReminderRequested $event): void
    {
        Mail::to($event->user)->send(new PaymentReminderMail(
            $event->user,
            $event->subscriptions,
        ));
    }
}
