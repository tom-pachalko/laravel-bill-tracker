<?php

namespace App\Models;

use App\Enums\SubscriptionInterval;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $name
 * @property string $amount
 * @property string $currency
 * @property SubscriptionInterval $interval
 * @property Carbon $next_payment_on
 * @property int $user_id
 */
#[Fillable(['name', 'amount', 'currency', 'interval', 'next_payment_on'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'interval' => SubscriptionInterval::class,
            'next_payment_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /**
     * Amount normalized to a monthly figure (yearly ÷ 12).
     */
    public function monthlyAmount(): string
    {
        $amount = (string) $this->amount;

        if ($this->interval === SubscriptionInterval::Yearly) {
            return bcdiv($amount, '12', 2);
        }

        return bcadd($amount, '0', 2);
    }
}
