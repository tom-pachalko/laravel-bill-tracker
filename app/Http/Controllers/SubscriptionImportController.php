<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportSubscriptionCsvRequest;
use App\Models\Subscription;
use App\Services\SubscriptionCsvImporter;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class SubscriptionImportController extends Controller
{
    /**
     * Import subscriptions from an uploaded CSV file.
     */
    public function __invoke(
        ImportSubscriptionCsvRequest $request,
        SubscriptionCsvImporter $importer,
    ): RedirectResponse {
        $this->authorize('create', Subscription::class);

        try {
            $result = $importer->import($request->user(), $request->file('file'));
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('subscriptions.index')
                ->withErrors(['file' => $exception->getMessage()]);
        }

        $status = __('Imported :imported subscription(s). Skipped :skipped row(s).', [
            'imported' => $result['imported'],
            'skipped' => $result['skipped'],
        ]);

        $redirect = redirect()
            ->route('subscriptions.index')
            ->with('status', $status);

        if ($result['errors'] !== []) {
            $redirect->with('import_errors', array_slice($result['errors'], 0, 10));
        }

        return $redirect;
    }
}
