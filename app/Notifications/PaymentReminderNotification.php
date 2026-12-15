<?php

namespace App\Notifications;

use App\Mail\PaymentReminderMail;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Notification;

class PaymentReminderNotification extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, Subscription>  $subscriptions
     */
    public function __construct(
        public User $user,
        public Collection $subscriptions,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): PaymentReminderMail
    {
        return (new PaymentReminderMail(
            $this->user,
            $this->subscriptions,
        ))->to($notifiable->email);
    }
}
