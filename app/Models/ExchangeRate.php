<?php

namespace App\Models;

use App\Enums\Currency;
use Database\Factories\ExchangeRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * @property Currency $currency
 * @property string $rate_to_pln
 * @property Carbon $effective_on
 */
#[Fillable(['currency', 'rate_to_pln', 'effective_on'])]
class ExchangeRate extends Model
{
    /** @use HasFactory<ExchangeRateFactory> */
    use HasFactory;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'rate_to_pln' => 'decimal:6',
            'effective_on' => 'date',
        ];
    }

    /**
     * Mid rate to PLN for the given currency code (PLN is always 1).
     */
    public static function rateToPln(Currency|string $currency): string
    {
        $code = $currency instanceof Currency
            ? $currency
            : Currency::from(strtoupper($currency));

        if ($code === Currency::Pln) {
            return '1';
        }

        return Cache::rememberForever(
            static::cacheKey($code),
            function () use ($code): string {
                $rate = static::query()
                    ->where('currency', $code->value)
                    ->value('rate_to_pln');

                if ($rate === null) {
                    throw new RuntimeException("Missing exchange rate for {$code->value}.");
                }

                return (string) $rate;
            },
        );
    }

    /**
     * Drop cached mid rates so the next read hits the database.
     */
    public static function forgetCachedRates(): void
    {
        foreach (Currency::foreign() as $currency) {
            Cache::forget(static::cacheKey($currency));
        }
    }

    /**
     * Oldest effective date among the given foreign currency rates (for dashboard footnote).
     *
     * @param  list<string>  $currencyCodes
     */
    public static function oldestEffectiveOn(array $currencyCodes): ?Carbon
    {
        if ($currencyCodes === []) {
            return null;
        }

        $date = static::query()
            ->whereIn('currency', $currencyCodes)
            ->min('effective_on');

        return $date !== null ? Carbon::parse($date)->startOfDay() : null;
    }

    private static function cacheKey(Currency $currency): string
    {
        return 'exchange_rate:'.$currency->value;
    }
}
