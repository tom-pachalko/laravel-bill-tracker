<?php

namespace App\Filters;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Enums\SubscriptionListScope;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        /** @var self::DUE_*|null */
        public ?string $due = null,
        public ?int $tagId = null,
        public SubscriptionListScope $scope = SubscriptionListScope::Active,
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
        return new self(
            q: self::parseOptionalString($validated['q'] ?? null),
            currency: self::parseCurrency($validated['currency'] ?? null),
            interval: self::parseInterval($validated['interval'] ?? null),
            due: self::parseOptionalString($validated['due'] ?? null),
            tagId: self::parseTagId($validated['tag'] ?? null),
            scope: self::parseScope($validated['trashed'] ?? null),
        );
    }

    public function isTrashed(): bool
    {
        return $this->scope === SubscriptionListScope::Trash;
    }

    /**
     * Apply name / currency / interval / due constraints (tag ownership stays on User).
     *
     * @param  Builder<Subscription>|HasMany<Subscription, User>  $query
     */
    public function applyTo(Builder|HasMany $query): void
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
            'trashed' => $this->isTrashed() ? 1 : null,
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
        return $this->withScope(SubscriptionListScope::Active);
    }

    /**
     * Copy with trash on (Trash tab), keeping other filters.
     */
    public function forTrashTab(): self
    {
        return $this->withScope(SubscriptionListScope::Trash);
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
            scope: $this->scope,
        );
    }

    /**
     * Drop list filters; keep Active/Trash only.
     */
    public function withoutListFilters(): self
    {
        return new self(scope: $this->scope);
    }

    /**
     * Copy with trash forced off (CSV export is active-only).
     */
    public function forActiveExport(): self
    {
        return $this->forActiveTab();
    }

    private function withScope(SubscriptionListScope $scope): self
    {
        return new self(
            q: $this->q,
            currency: $this->currency,
            interval: $this->interval,
            due: $this->due,
            tagId: $this->tagId,
            scope: $scope,
        );
    }

    private static function parseOptionalString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function parseCurrency(mixed $value): ?Currency
    {
        if ($value instanceof Currency) {
            return $value;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        return Currency::from($value);
    }

    private static function parseInterval(mixed $value): ?SubscriptionInterval
    {
        if ($value instanceof SubscriptionInterval) {
            return $value;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        return SubscriptionInterval::from($value);
    }

    private static function parseTagId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $tagId = (int) $value;

        return $tagId === 0 ? null : $tagId;
    }

    private static function parseScope(mixed $value): SubscriptionListScope
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN)
            ? SubscriptionListScope::Trash
            : SubscriptionListScope::Active;
    }
}
