<?php

namespace Database\Seeders;

use App\Enums\Currency;
use App\Models\ExchangeRate;
use Illuminate\Database\Seeder;

class ExchangeRateSeeder extends Seeder
{
    /**
     * Seed static offline rates so the app works before the first NBP fetch.
     */
    public function run(): void
    {
        $effectiveOn = now()->toDateString();

        ExchangeRate::query()->updateOrCreate(
            ['currency' => Currency::Eur->value],
            [
                'rate_to_pln' => '4.250000',
                'effective_on' => $effectiveOn,
            ],
        );

        ExchangeRate::query()->updateOrCreate(
            ['currency' => Currency::Usd->value],
            [
                'rate_to_pln' => '3.950000',
                'effective_on' => $effectiveOn,
            ],
        );

        ExchangeRate::forgetCachedRates();
    }
}
