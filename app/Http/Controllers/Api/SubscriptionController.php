<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexSubscriptionRequest;
use App\Http\Requests\StoreSubscriptionRequest;
use App\Http\Requests\UpdateSubscriptionRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SubscriptionController extends Controller
{
    /**
     * List the authenticated user's active subscriptions.
     */
    public function index(IndexSubscriptionRequest $request): AnonymousResourceCollection
    {
        [
            'subscriptions' => $subscriptions,
        ] = $request->user()->subscriptionIndex($request->filters());

        return SubscriptionResource::collection($subscriptions);
    }

    /**
     * Store a newly created subscription.
     */
    public function store(StoreSubscriptionRequest $request): JsonResponse
    {
        $this->authorize('create', Subscription::class);

        $subscription = $request->user()->subscriptions()->create($request->subscriptionAttributes());
        $subscription->tags()->sync($request->tagIds());
        $subscription->load('tags');

        return (new SubscriptionResource($subscription))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the subscription.
     */
    public function show(Subscription $subscription): SubscriptionResource
    {
        $this->authorize('view', $subscription);

        $subscription->load('tags');

        return new SubscriptionResource($subscription);
    }

    /**
     * Update the subscription.
     */
    public function update(
        UpdateSubscriptionRequest $request,
        Subscription $subscription,
    ): SubscriptionResource {
        $this->authorize('update', $subscription);

        $subscription->update($request->subscriptionAttributes());
        $subscription->tags()->sync($request->tagIds());
        $subscription->load('tags');

        return new SubscriptionResource($subscription);
    }

    /**
     * Soft-delete the subscription.
     */
    public function destroy(Subscription $subscription): Response
    {
        $this->authorize('delete', $subscription);

        $subscription->delete();

        return response()->noContent();
    }
}
