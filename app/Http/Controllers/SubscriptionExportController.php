<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexSubscriptionRequest;
use App\Services\SubscriptionCsvExporter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionExportController extends Controller
{
    /**
     * Download the authenticated user's active subscriptions as CSV.
     */
    public function __invoke(IndexSubscriptionRequest $request, SubscriptionCsvExporter $exporter): StreamedResponse
    {
        return $exporter->download(
            $request->user(),
            $request->filters()->forActiveExport(),
        );
    }
}
