<?php

namespace App\Filters;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final readonly class SubscriptionIndexFilters
{
    public const string DUE_OVERDUE = 'overdue';

    public const string DUE_NEXT_7 = 'next_7';

    public const string DUE_NEXT_30 = 'next_30';

    /**
     * @param  self::DUE_*|null  $due
     */
    public function __construct(
        public ?string $q = null,
        public ?Currency $currency = null,
        public ?SubscriptionInterval $interval = null,
        public ?string $due = null,
        public ?int $tagId = null,
        public bool $trashed = false,
    ) {}

    /**
     * @param  array{
     *     q?: string|null,
     *     currency?: Currency|string|null,
     *     interval?: SubscriptionInterval|string|null,
     *     due?: string|null,
     *     tag?: int|string|null,
     *     trashed?: mixed
     * }  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $q = trim((string) ($validated['q'] ?? ''));
        $q = $q === '' ? null : $q;

        $currency = $validated['currency'] ?? null;
        if (is_string($currency) && $currency !== '') {
            $currency = Currency::from($currency);
        } elseif (! $currency instanceof Currency) {
            $currency = null;
        }

        $interval = $validated['interval'] ?? null;
        if (is_string($interval) && $interval !== '') {
            $interval = SubscriptionInterval::from($interval);
        } elseif (! $interval instanceof SubscriptionInterval) {
            $interval = null;
        }

        $due = $validated['due'] ?? null;
        $due = is_string($due) && $due !== '' ? $due : null;

        $tagId = isset($validated['tag']) && $validated['tag'] !== '' && $validated['tag'] !== null
            ? (int) $validated['tag']
            : null;

        if ($tagId === 0) {
            $tagId = null;
        }

        return new self(
            q: $q,
            currency: $currency,
            interval: $interval,
            due: $due,
            tagId: $tagId,
            trashed: filter_var($validated['trashed'] ?? false, FILTER_VALIDATE_BOOLEAN),
        );
    }

    /**
     * Apply name / currency / interval / due constraints (tag ownership stays on User).
     *
     * @param  Builder<Subscription>  $query
     */
    public function applyTo(Builder $query): void
    {
        if ($this->q !== null) {
            $like = '%'.addcslashes($this->q, '%_\\').'%';
            $query->where('name', 'like', $like);
        }

        if ($this->currency !== null) {
            $query->where('currency', $this->currency->value);
        }

        if ($this->interval !== null) {
            $query->where('interval', $this->interval->value);
        }

        if ($this->due === null) {
            return;
        }

        $today = Carbon::today();

        match ($this->due) {
            self::DUE_OVERDUE => $query->whereDate('next_payment_on', '<', $today),
            self::DUE_NEXT_7 => $query
                ->whereDate('next_payment_on', '>=', $today)
                ->whereDate('next_payment_on', '<=', $today->copy()->addDays(7)),
            self::DUE_NEXT_30 => $query
                ->whereDate('next_payment_on', '>=', $today)
                ->whereDate('next_payment_on', '<=', $today->copy()->addDays(30)),
            default => null,
        };
    }

    /**
     * Query string params for index / export links (omit empty values).
     *
     * @return array<string, string|int>
     */
    public function toQuery(): array
    {
        return array_filter([
            'q' => $this->q,
            'currency' => $this->currency?->value,
            'interval' => $this->interval?->value,
            'due' => $this->due,
            'tag' => $this->tagId,
            'trashed' => $this->trashed ? 1 : null,
        ], fn (string|int|null $value): bool => $value !== null && $value !== '');
    }

    /**
     * Whether any list filter other than Active/Trash is set.
     */
    public function hasListFilters(): bool
    {
        return $this->q !== null
            || $this->currency !== null
            || $this->interval !== null
            || $this->due !== null
            || $this->tagId !== null;
    }

    /**
     * Copy with trash forced off (CSV export / Active tab).
     */
    public function forActiveTab(): self
    {
        return new self(
            q: $this->q,
            currency: $this->currency,
            interval: $this->interval,
            due: $this->due,
            tagId: $this->tagId,
            trashed: false,
        );
    }

    /**
     * Copy with trash on (Trash tab), keeping other filters.
     */
    public function forTrashTab(): self
    {
        return new self(
            q: $this->q,
            currency: $this->currency,
            interval: $this->interval,
            due: $this->due,
            tagId: $this->tagId,
            trashed: true,
        );
    }

    /**
     * Copy with a different tag (or none), keeping other filters.
     */
    public function withTag(?int $tagId): self
    {
        return new self(
            q: $this->q,
            currency: $this->currency,
            interval: $this->interval,
            due: $this->due,
            tagId: $tagId,
            trashed: $this->trashed,
        );
    }

    /**
     * Drop list filters; keep Active/Trash only.
     */
    public function withoutListFilters(): self
    {
        return new self(trashed: $this->trashed);
    }

    /**
     * Copy with trash forced off (CSV export is active-only).
     */
    public function forActiveExport(): self
    {
        return $this->forActiveTab();
    }
}
