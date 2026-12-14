<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexSubscriptionRequest;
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
    public function index(IndexSubscriptionRequest $request): View
    {
        $user = $request->user();
        $filters = $request->filters();
        $trashed = $filters->isTrashed();

        [
            'subscriptions' => $subscriptions,
            'selectedTag' => $selectedTag,
        ] = $trashed
            ? $user->subscriptionTrashIndex($filters)
            : $user->subscriptionIndex($filters);

        $filterTags = $user->tags()->orderBy('name')->get();

        return view('subscriptions.index', compact(
            'subscriptions',
            'filterTags',
            'selectedTag',
            'trashed',
            'filters',
        ));
    }

    /**
     * Show the form for creating a new subscription.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', Subscription::class);

        $availableTags = $request->user()->tags()->orderBy('name')->get();

        return view('subscriptions.create', compact('availableTags'));
    }

    /**
     * Store a newly created subscription.
     */
    public function store(StoreSubscriptionRequest $request): RedirectResponse
    {
        $this->authorize('create', Subscription::class);

        $subscription = $request->user()->subscriptions()->create($request->subscriptionAttributes());
        $subscription->tags()->sync($request->tagIds());

        return redirect()
            ->route('subscriptions.index')
            ->with('status', __('Subscription created.'));
    }

    /**
     * Show the form for editing the subscription.
     */
    public function edit(Request $request, Subscription $subscription): View
    {
        $this->authorize('update', $subscription);

        $subscription->load([
            'tags',
            'payments' => fn ($query) => $query->orderByDesc('covers_on')->orderByDesc('id'),
        ]);
        $availableTags = $request->user()->tags()->orderBy('name')->get();

        return view('subscriptions.edit', compact('subscription', 'availableTags'));
    }

    /**
     * Update the subscription.
     */
    public function update(UpdateSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $this->authorize('update', $subscription);

        $subscription->update($request->subscriptionAttributes());
        $subscription->tags()->sync($request->tagIds());

        return redirect()
            ->route('subscriptions.index')
            ->with('status', __('Subscription updated.'));
    }

    /**
     * Soft-delete the subscription (move to trash).
     */
    public function destroy(Subscription $subscription): RedirectResponse
    {
        $this->authorize('delete', $subscription);

        $subscription->delete();

        return redirect()
            ->route('subscriptions.index')
            ->with('status', __('Subscription moved to trash.'));
    }

    /**
     * Restore a soft-deleted subscription.
     */
    public function restore(Subscription $subscription): RedirectResponse
    {
        $this->authorize('restore', $subscription);

        $subscription->restore();

        return redirect()
            ->route('subscriptions.index', ['trashed' => 1])
            ->with('status', __('Subscription restored.'));
    }
}
