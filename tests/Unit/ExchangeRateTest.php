<?php

namespace Tests\Unit;

use App\Enums\Currency;
use App\Models\ExchangeRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ExchangeRateTest extends TestCase
{
    use RefreshDatabase;

    public function test_pln_rate_is_always_one_without_a_row(): void
    {
        $this->assertSame('1', ExchangeRate::rateToPln(Currency::Pln));
        $this->assertSame('1', ExchangeRate::rateToPln('pln'));
    }

    public function test_foreign_rate_is_read_from_the_database(): void
    {
        ExchangeRate::factory()->eur()->create([
            'rate_to_pln' => '4.250000',
        ]);

        $this->assertSame('4.250000', ExchangeRate::rateToPln(Currency::Eur));
    }

    public function test_missing_foreign_rate_throws(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing exchange rate for USD.');

        ExchangeRate::rateToPln(Currency::Usd);
    }

    public function test_cached_rate_survives_database_update_until_forgotten(): void
    {
        $rate = ExchangeRate::factory()->eur()->create([
            'rate_to_pln' => '4.250000',
        ]);

        $this->assertSame('4.250000', ExchangeRate::rateToPln(Currency::Eur));

        $rate->update(['rate_to_pln' => '4.990000']);

        $this->assertSame('4.250000', ExchangeRate::rateToPln(Currency::Eur));

        ExchangeRate::forgetCachedRates();

        $this->assertSame('4.990000', ExchangeRate::rateToPln(Currency::Eur));
    }
}
