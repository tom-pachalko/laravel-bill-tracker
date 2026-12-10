<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Services\SubscriptionCsvExporter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionExportController extends Controller
{
    /**
     * Download the authenticated user's active subscriptions as CSV.
     */
    public function __invoke(Request $request, SubscriptionCsvExporter $exporter): StreamedResponse
    {
        $this->authorize('viewAny', Subscription::class);

        return $exporter->download($request->user());
    }
}
