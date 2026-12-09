<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
     * Sum of subscription amounts normalized to a monthly figure (PLN).
     */
    public function estimatedMonthlyTotal(): string
    {
        return $this->subscriptions->reduce(
            fn (string $carry, Subscription $subscription): string => bcadd($carry, $subscription->monthlyAmount(), 2),
            '0.00',
        );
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
}
