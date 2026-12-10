<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Support\MoneyFactory;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Money\Money;
use RuntimeException;

/**
 * @property string $name
 * @property string $amount
 * @property Currency $currency
 * @property SubscriptionInterval $interval
 * @property Carbon $next_payment_on
 * @property Carbon|null $deleted_at
 * @property int $user_id
 */
#[Fillable(['name', 'amount', 'currency', 'interval', 'next_payment_on'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'currency' => Currency::class,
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
    public function monthlyAmount(): Money
    {
        $amount = MoneyFactory::of((string) $this->amount, $this->currency->value);

        if ($this->interval === SubscriptionInterval::Yearly) {
            return $amount->divide(12);
        }

        return $amount;
    }

    /**
     * Monthly amount converted to PLN using the latest stored NBP mid rate.
     */
    public function monthlyAmountInPln(): Money
    {
        $monthly = $this->monthlyAmount();

        if ($this->currency === Currency::Pln) {
            return $monthly;
        }

        $converted = $monthly->multiply(ExchangeRate::rateToPln($this->currency));

        return MoneyFactory::redenominate($converted, Currency::Pln->value);
    }

    /**
     * Move next_payment_on forward by one billing period.
     */
    public function addOneBillingPeriod(): void
    {
        $this->next_payment_on = match ($this->interval) {
            SubscriptionInterval::Monthly => $this->next_payment_on->copy()->addMonthNoOverflow(),
            SubscriptionInterval::Yearly => $this->next_payment_on->copy()->addYearNoOverflow(),
        };
    }

    /**
     * Record payment(s) for due period(s) and catch up next_payment_on to today or later.
     *
     * @return Collection<int, SubscriptionPayment>
     */
    public function markPaid(): Collection
    {
        return DB::transaction(function () {
            $payments = collect();
            $today = Carbon::today();
            $iterations = 0;

            do {
                if (++$iterations > 120) {
                    throw new RuntimeException('Mark paid exceeded the maximum number of billing periods.');
                }

                $payments->push($this->payments()->create([
                    'covers_on' => $this->next_payment_on->toDateString(),
                    'paid_on' => $today->toDateString(),
                    'amount' => $this->amount,
                    'currency' => $this->currency->value,
                ]));

                $this->addOneBillingPeriod();
            } while ($this->next_payment_on->lt($today));

            $this->save();

            return $payments;
        });
    }
}
