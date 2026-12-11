<?php

namespace App\Events;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentReminderRequested
{
    use Dispatchable, SerializesModels;

    /**
     * @param  Collection<int, Subscription>  $subscriptions
     */
    public function __construct(
        public User $user,
        public Collection $subscriptions,
    ) {}
}
