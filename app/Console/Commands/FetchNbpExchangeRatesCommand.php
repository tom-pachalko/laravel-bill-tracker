<?php

namespace App\Console\Commands;

use App\Enums\Currency;
use App\Models\ExchangeRate;
use App\Services\NbpExchangeRateClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

#[Signature('rates:fetch-nbp')]
#[Description('Fetch EUR and USD mid rates from NBP Table A')]
class FetchNbpExchangeRatesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(NbpExchangeRateClient $client): int
    {
        try {
            $fetched = [];

            foreach (Currency::foreign() as $currency) {
                $fetched[] = $client->fetch($currency);
            }

            DB::transaction(function () use ($fetched): void {
                foreach ($fetched as $rate) {
                    ExchangeRate::query()->updateOrCreate(
                        ['currency' => $rate['currency']->value],
                        [
                            'rate_to_pln' => $rate['rate_to_pln'],
                            'effective_on' => $rate['effective_on'],
                        ],
                    );
                }
            });

            ExchangeRate::forgetCachedRates();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($fetched as $rate) {
            $this->info(sprintf(
                '%s: %s (effective %s)',
                $rate['currency']->value,
                $rate['rate_to_pln'],
                $rate['effective_on'],
            ));
        }

        return self::SUCCESS;
    }
}
