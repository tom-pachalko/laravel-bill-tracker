<?php

namespace App\Http\Controllers;

use App\Support\MoneyFactory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $user->load('subscriptions');

        return view('dashboard', [
            'monthlyTotal' => MoneyFactory::format($user->estimatedMonthlyTotal()),
            'ratesAsOf' => $user->exchangeRatesAsOf(),
            'subscriptionCount' => $user->subscriptions->count(),
            'upcomingSubscriptions' => $user->upcomingSubscriptions(),
        ]);
    }
}
