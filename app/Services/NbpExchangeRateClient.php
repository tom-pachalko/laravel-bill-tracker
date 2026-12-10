<?php

namespace App\Services;

use App\Enums\Currency;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class NbpExchangeRateClient
{
    private const string BASE_URL = 'https://api.nbp.pl/api/exchangerates/rates/a';

    /**
     * Fetch the latest Table A mid rate for a foreign currency.
     *
     * @return array{currency: Currency, rate_to_pln: string, effective_on: string}
     */
    public function fetch(Currency $currency): array
    {
        if ($currency === Currency::Pln) {
            throw new InvalidArgumentException('PLN does not need an NBP rate.');
        }

        $code = strtolower($currency->value);

        try {
            $response = Http::acceptJson()
                ->get(self::BASE_URL.'/'.$code.'/', [
                    'format' => 'json',
                ])
                ->throw();
        } catch (RequestException $exception) {
            throw new RuntimeException(
                "Failed to fetch NBP rate for {$currency->value}.",
                previous: $exception,
            );
        }

        /** @var array<string, mixed> $payload */
        $payload = $response->json();
        $rate = $payload['rates'][0] ?? null;

        if (! is_array($rate) || ! isset($rate['mid'], $rate['effectiveDate'])) {
            throw new RuntimeException("Unexpected NBP response for {$currency->value}.");
        }

        return [
            'currency' => $currency,
            'rate_to_pln' => number_format((float) $rate['mid'], 6, '.', ''),
            'effective_on' => (string) $rate['effectiveDate'],
        ];
    }
}
