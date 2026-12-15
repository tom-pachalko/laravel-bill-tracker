<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Models\ExchangeRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FetchNbpExchangeRatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_fetches_and_upserts_eur_and_usd_rates(): void
    {
        Http::fake([
            'api.nbp.pl/api/exchangerates/rates/a/eur*' => Http::response([
                'table' => 'A',
                'code' => 'EUR',
                'rates' => [
                    [
                        'no' => '239/A/NBP/2026',
                        'effectiveDate' => '2026-12-09',
                        'mid' => 4.4513,
                    ],
                ],
            ]),
            'api.nbp.pl/api/exchangerates/rates/a/usd*' => Http::response([
                'table' => 'A',
                'code' => 'USD',
                'rates' => [
                    [
                        'no' => '239/A/NBP/2026',
                        'effectiveDate' => '2026-12-09',
                        'mid' => 4.0958,
                    ],
                ],
            ]),
        ]);

        ExchangeRate::factory()->eur()->create([
            'rate_to_pln' => '4.250000',
            'effective_on' => '2026-01-01',
        ]);

        $this->artisan('rates:fetch-nbp')
            ->expectsOutputToContain('EUR: 4.451300')
            ->expectsOutputToContain('USD: 4.095800')
            ->assertSuccessful();

        $eur = ExchangeRate::query()->where('currency', Currency::Eur->value)->first();
        $usd = ExchangeRate::query()->where('currency', Currency::Usd->value)->first();

        $this->assertNotNull($eur);
        $this->assertSame('4.451300', $eur->rate_to_pln);
        $this->assertSame('2026-12-09', $eur->effective_on->toDateString());

        $this->assertNotNull($usd);
        $this->assertSame('4.095800', $usd->rate_to_pln);
        $this->assertSame('2026-12-09', $usd->effective_on->toDateString());

        Http::assertSentCount(2);
    }

    public function test_fails_when_nbp_is_unavailable(): void
    {
        Http::fake([
            'api.nbp.pl/*' => Http::response('Service unavailable', 503),
        ]);

        $this->artisan('rates:fetch-nbp')
            ->expectsOutputToContain('Failed to fetch NBP rate for EUR.')
            ->assertFailed();

        $this->assertSame(0, ExchangeRate::query()->count());
    }

    public function test_successful_fetch_invalidates_cached_rates(): void
    {
        Http::fake([
            'api.nbp.pl/api/exchangerates/rates/a/eur*' => Http::response([
                'table' => 'A',
                'code' => 'EUR',
                'rates' => [
                    [
                        'no' => '239/A/NBP/2026',
                        'effectiveDate' => '2026-12-09',
                        'mid' => 4.4513,
                    ],
                ],
            ]),
            'api.nbp.pl/api/exchangerates/rates/a/usd*' => Http::response([
                'table' => 'A',
                'code' => 'USD',
                'rates' => [
                    [
                        'no' => '239/A/NBP/2026',
                        'effectiveDate' => '2026-12-09',
                        'mid' => 4.0958,
                    ],
                ],
            ]),
        ]);

        ExchangeRate::factory()->eur()->create([
            'rate_to_pln' => '4.250000',
            'effective_on' => '2026-01-01',
        ]);

        $this->assertSame('4.250000', ExchangeRate::rateToPln(Currency::Eur));

        $this->artisan('rates:fetch-nbp')->assertSuccessful();

        $this->assertSame('4.451300', ExchangeRate::rateToPln(Currency::Eur));
        $this->assertSame('4.095800', ExchangeRate::rateToPln(Currency::Usd));
    }
}
