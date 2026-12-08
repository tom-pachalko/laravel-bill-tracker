<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $user->load('subscriptions');

        return view('dashboard', [
            'monthlyTotal' => $user->estimatedMonthlyTotal(),
            'subscriptionCount' => $user->subscriptions->count(),
            'upcomingSubscriptions' => $user->upcomingSubscriptions(),
        ]);
    }
}
