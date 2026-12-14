<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;

class SubscriptionPaymentController extends Controller
{
    /**
     * Record payment(s) and advance the subscription's next due date.
     */
    public function store(Subscription $subscription): JsonResponse
    {
        $this->authorize('update', $subscription);

        $payments = $subscription->markPaid();
        $subscription->load('tags');

        return response()->json([
            ...(new SubscriptionResource($subscription))->resolve(),
            'payments_created' => $payments->count(),
        ]);
    }
}
