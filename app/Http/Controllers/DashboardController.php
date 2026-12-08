<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $subscriptions = $request->user()
            ->subscriptions()
            ->get();

        $subscriptionCount = $subscriptions->count();

        $monthlyTotal = $subscriptions->reduce(
            fn (string $carry, Subscription $subscription): string => bcadd($carry, $subscription->monthlyAmount(), 2),
            '0.00',
        );

        $upcomingSubscriptions = $request->user()
            ->subscriptions()
            ->whereDate('next_payment_on', '>=', Carbon::today())
            ->orderBy('next_payment_on')
            ->limit(10)
            ->get();

        return view('dashboard', [
            'monthlyTotal' => $monthlyTotal,
            'subscriptionCount' => $subscriptionCount,
            'upcomingSubscriptions' => $upcomingSubscriptions,
        ]);
    }
}
