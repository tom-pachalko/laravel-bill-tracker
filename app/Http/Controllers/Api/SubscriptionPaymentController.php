<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;

class SubscriptionPaymentController extends Controller
{
    /**
     * Record payment(s) and advance the subscription's next due date.
     */
    public function store(Subscription $subscription): SubscriptionResource
    {
        $this->authorize('update', $subscription);

        $payments = $subscription->markPaid();
        $subscription->load('tags');

        return (new SubscriptionResource($subscription))->additional([
            'payments_created' => $payments->count(),
        ]);
    }
}
