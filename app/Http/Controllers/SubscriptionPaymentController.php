<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;

class SubscriptionPaymentController extends Controller
{
    /**
     * Record payment(s) and advance the subscription's next due date.
     */
    public function store(Subscription $subscription): RedirectResponse
    {
        $this->authorize('update', $subscription);

        $subscription->markPaid();

        return back()->with('status', __('Payment recorded.'));
    }
}
