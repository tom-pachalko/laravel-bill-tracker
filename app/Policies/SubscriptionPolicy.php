<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;

class SubscriptionPolicy
{
    /**
     * Determine whether the user can see the subscriptions list.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the subscription.
     */
    public function view(User $user, Subscription $subscription): bool
    {
        return $this->owns($user, $subscription);
    }

    /**
     * Determine whether the user can create subscriptions.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the subscription.
     */
    public function update(User $user, Subscription $subscription): bool
    {
        return $this->owns($user, $subscription);
    }

    /**
     * Determine whether the user can delete the subscription.
     */
    public function delete(User $user, Subscription $subscription): bool
    {
        return $this->owns($user, $subscription);
    }

    /**
     * Determine whether the user can restore the subscription.
     */
    public function restore(User $user, Subscription $subscription): bool
    {
        return $this->owns($user, $subscription);
    }

    private function owns(User $user, Subscription $subscription): bool
    {
        return $user->id === $subscription->user_id;
    }
}
