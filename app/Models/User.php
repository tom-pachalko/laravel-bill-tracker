<?php

namespace App\Models;

use App\Enums\Currency;
use App\Filters\SubscriptionIndexFilters;
use App\Support\MoneyFactory;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Money\Money;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasMany<Tag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /**
     * Sum of subscription amounts normalized to a monthly figure in PLN.
     */
    public function estimatedMonthlyTotal(): Money
    {
        return $this->subscriptions->reduce(
            fn (Money $carry, Subscription $subscription): Money => $carry->add($subscription->monthlyAmountInPln()),
            MoneyFactory::zero('PLN'),
        );
    }

    /**
     * Effective date for NBP rates used by non-PLN subscriptions, if any.
     */
    public function exchangeRatesAsOf(): ?Carbon
    {
        $foreignCodes = $this->subscriptions
            ->pluck('currency')
            ->unique()
            ->reject(fn (Currency $currency): bool => $currency === Currency::Pln)
            ->map(fn (Currency $currency): string => $currency->value)
            ->values()
            ->all();

        return ExchangeRate::oldestEffectiveOn($foreignCodes);
    }

    /**
     * Next payments due today or later, soonest first.
     *
     * @return Collection<int, Subscription>
     */
    public function upcomingSubscriptions(int $limit = 10): Collection
    {
        return $this->subscriptions()
            ->whereDate('next_payment_on', '>=', Carbon::today())
            ->orderBy('next_payment_on')
            ->limit($limit)
            ->get();
    }

    /**
     * Active subscriptions for the index page, with optional list filters.
     *
     * Unknown or foreign tag ids yield an empty list.
     *
     * @return array{subscriptions: LengthAwarePaginator<int, Subscription>, selectedTag: Tag|null}
     */
    public function subscriptionIndex(SubscriptionIndexFilters $filters): array
    {
        return $this->buildSubscriptionIndex(
            $filters,
            $this->subscriptions()->with('tags')->orderBy('next_payment_on'),
        );
    }

    /**
     * Soft-deleted subscriptions for the trash index, with optional list filters.
     *
     * Unknown or foreign tag ids yield an empty list.
     *
     * @return array{subscriptions: LengthAwarePaginator<int, Subscription>, selectedTag: Tag|null}
     */
    public function subscriptionTrashIndex(SubscriptionIndexFilters $filters): array
    {
        return $this->buildSubscriptionIndex(
            $filters,
            $this->subscriptions()->onlyTrashed()->with('tags')->orderBy('next_payment_on'),
        );
    }

    /**
     * Apply owned-tag + column filters to a subscriptions query.
     *
     * Unknown or foreign tag ids force an empty result set.
     *
     * @param  HasMany<Subscription, $this>|Builder<Subscription>  $query
     */
    public function applySubscriptionIndexFilters(mixed $query, SubscriptionIndexFilters $filters): ?Tag
    {
        $selectedTag = $filters->tagId !== null
            ? $this->tags()->whereKey($filters->tagId)->first()
            : null;

        if ($filters->tagId !== null && $selectedTag === null) {
            $query->whereKey([]);

            return null;
        }

        if ($selectedTag !== null) {
            $query->whereHas(
                'tags',
                fn ($tags) => $tags->where('tags.id', $selectedTag->id)
            );
        }

        $filters->applyTo($query);

        return $selectedTag;
    }

    /**
     * @param  HasMany<Subscription, $this>|Builder<Subscription>  $query
     * @return array{subscriptions: LengthAwarePaginator<int, Subscription>, selectedTag: Tag|null}
     */
    private function buildSubscriptionIndex(SubscriptionIndexFilters $filters, mixed $query): array
    {
        $selectedTag = $this->applySubscriptionIndexFilters($query, $filters);

        return [
            'subscriptions' => $query->paginate(15)->withQueryString(),
            'selectedTag' => $selectedTag,
        ];
    }
}
