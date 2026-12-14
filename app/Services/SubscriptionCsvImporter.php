<?php

namespace App\Services;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

class SubscriptionCsvImporter
{
    private const int MAX_ROWS = 500;

    /**
     * Import subscriptions from a CSV file for the given user.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function import(User $user, UploadedFile $file): array
    {
        $handle = $this->openFile($file);

        try {
            $this->assertValidHeader($handle);

            $imported = 0;
            $skipped = 0;
            /** @var list<string> $errors */
            $errors = [];
            $rowNumber = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                if ($rowNumber - 1 > self::MAX_ROWS) {
                    $errors[] = __('Stopped after :max data rows (limit reached).', [
                        'max' => self::MAX_ROWS,
                    ]);
                    break;
                }

                $outcome = $this->importRow($user, $row, $rowNumber);

                if ($outcome['status'] === 'blank') {
                    continue;
                }

                if ($outcome['status'] === 'imported') {
                    $imported++;

                    continue;
                }

                $skipped++;
                $errors[] = $outcome['error'];
            }
        } finally {
            fclose($handle);
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @return resource
     */
    private function openFile(UploadedFile $file)
    {
        $path = $file->getRealPath();

        if ($path === false) {
            throw new RuntimeException(__('Unable to read the uploaded CSV file.'));
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException(__('Unable to open the uploaded CSV file.'));
        }

        return $handle;
    }

    /**
     * @param  resource  $handle
     */
    private function assertValidHeader($handle): void
    {
        $header = fgetcsv($handle);

        if ($header === false) {
            throw new RuntimeException(__('The CSV file is empty.'));
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? $header[0];

        if ($header !== SubscriptionCsvExporter::HEADERS) {
            throw new RuntimeException(
                __('Invalid CSV header. Expected: :header', [
                    'header' => implode(',', SubscriptionCsvExporter::HEADERS),
                ])
            );
        }
    }

    /**
     * @param  list<string|null>  $row
     * @return array{status: 'blank'|'imported'|'skipped', error?: string}
     */
    private function importRow(User $user, array $row, int $rowNumber): array
    {
        if ($this->rowIsEmpty($row)) {
            return ['status' => 'blank'];
        }

        if (count($row) < count(SubscriptionCsvExporter::HEADERS)) {
            return [
                'status' => 'skipped',
                'error' => __('Row :row: expected :count columns.', [
                    'row' => $rowNumber,
                    'count' => count(SubscriptionCsvExporter::HEADERS),
                ]),
            ];
        }

        /** @var array{name: string|null, amount: string|null, currency: string|null, interval: string|null, next_payment_on: string|null, tags: string|null} $attributes */
        $attributes = array_combine(SubscriptionCsvExporter::HEADERS, array_slice($row, 0, 6));

        $validator = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'interval' => ['required', Rule::enum(SubscriptionInterval::class)],
            'next_payment_on' => ['required', 'date'],
            'tags' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return [
                'status' => 'skipped',
                'error' => __('Row :row: :message', [
                    'row' => $rowNumber,
                    'message' => $validator->errors()->first(),
                ]),
            ];
        }

        /** @var array{name: string, amount: mixed, currency: string, interval: string, next_payment_on: string, tags?: string|null} $validated */
        $validated = $validator->validated();

        DB::transaction(function () use ($user, $validated): void {
            $subscription = $user->subscriptions()->create([
                'name' => $validated['name'],
                'amount' => $validated['amount'],
                'currency' => $validated['currency'],
                'interval' => $validated['interval'],
                'next_payment_on' => $validated['next_payment_on'],
            ]);

            $subscription->tags()->sync($this->resolveTagIds($user, $validated['tags'] ?? null));
        });

        return ['status' => 'imported'];
    }

    /**
     * @param  list<string|null>  $row
     */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<int>
     */
    private function resolveTagIds(User $user, ?string $tagsColumn): array
    {
        if ($tagsColumn === null || trim($tagsColumn) === '') {
            return [];
        }

        $names = collect(explode('|', $tagsColumn))
            ->map(fn (string $name): string => trim($name))
            ->filter(fn (string $name): bool => $name !== '')
            ->unique()
            ->values();

        $ids = [];

        foreach ($names as $name) {
            $tag = $user->tags()->firstOrCreate(['name' => $name]);
            $ids[] = $tag->id;
        }

        return $ids;
    }
}
