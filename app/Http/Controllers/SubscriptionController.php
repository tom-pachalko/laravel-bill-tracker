<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubscriptionRequest;
use App\Http\Requests\UpdateSubscriptionRequest;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    /**
     * Display a listing of the user's subscriptions.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Subscription::class);

        $subscriptions = $request->user()
            ->subscriptions()
            ->orderBy('next_payment_on')
            ->get();

        return view('subscriptions.index', compact('subscriptions'));
    }

    /**
     * Show the form for creating a new subscription.
     */
    public function create(): View
    {
        $this->authorize('create', Subscription::class);

        return view('subscriptions.create');
    }

    /**
     * Store a newly created subscription.
     */
    public function store(StoreSubscriptionRequest $request): RedirectResponse
    {
        $this->authorize('create', Subscription::class);

        $request->user()->subscriptions()->create($request->subscriptionAttributes());

        return redirect()
            ->route('subscriptions.index')
            ->with('status', 'Subscription created.');
    }

    /**
     * Show the form for editing the subscription.
     */
    public function edit(Subscription $subscription): View
    {
        $this->authorize('update', $subscription);

        return view('subscriptions.edit', compact('subscription'));
    }

    /**
     * Update the subscription.
     */
    public function update(UpdateSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $this->authorize('update', $subscription);

        $subscription->update($request->subscriptionAttributes());

        return redirect()
            ->route('subscriptions.index')
            ->with('status', 'Subscription updated.');
    }

    /**
     * Remove the subscription.
     */
    public function destroy(Subscription $subscription): RedirectResponse
    {
        $this->authorize('delete', $subscription);

        $subscription->delete();

        return redirect()
            ->route('subscriptions.index')
            ->with('status', 'Subscription deleted.');
    }
}
