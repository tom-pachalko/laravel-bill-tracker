<?php

namespace Tests\Unit;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Models\ExchangeRate;
use App\Models\Subscription;
use App\Models\User;
use App\Support\MoneyFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionMonthlyAmountInPlnTest extends TestCase
{
    use RefreshDatabase;

    public function test_pln_monthly_amount_passes_through(): void
    {
        $subscription = Subscription::factory()
            ->for(User::factory())
            ->monthly()
            ->pln()
            ->create(['amount' => '49.99']);

        $this->assertTrue(
            $subscription->monthlyAmountInPln()->equals(MoneyFactory::of('49.99', 'PLN'))
        );
    }

    public function test_eur_monthly_amount_is_converted_with_stored_rate(): void
    {
        ExchangeRate::factory()->eur()->create([
            'rate_to_pln' => '4.250000',
            'effective_on' => '2026-12-01',
        ]);

        $subscription = Subscription::factory()
            ->for(User::factory())
            ->monthly()
            ->eur()
            ->create(['amount' => '10.00']);

        $this->assertTrue(
            $subscription->monthlyAmountInPln()->equals(MoneyFactory::of('42.50', 'PLN'))
        );
    }

    public function test_yearly_foreign_amount_is_divided_then_converted(): void
    {
        ExchangeRate::factory()->usd()->create([
            'rate_to_pln' => '4.000000',
            'effective_on' => '2026-12-01',
        ]);

        $subscription = Subscription::factory()
            ->for(User::factory())
            ->yearly()
            ->usd()
            ->create(['amount' => '120.00']);

        $this->assertTrue(
            $subscription->monthlyAmountInPln()->equals(MoneyFactory::of('40.00', 'PLN'))
        );
    }

    public function test_estimated_monthly_total_sums_converted_amounts(): void
    {
        ExchangeRate::factory()->eur()->create([
            'rate_to_pln' => '4.250000',
            'effective_on' => '2026-12-09',
        ]);

        $user = User::factory()->create();

        Subscription::factory()->for($user)->monthly()->pln()->create(['amount' => '10.00']);
        Subscription::factory()->for($user)->monthly()->eur()->create(['amount' => '10.00']);

        $user->load('subscriptions');

        $this->assertTrue(
            $user->estimatedMonthlyTotal()->equals(MoneyFactory::of('52.50', 'PLN'))
        );
        $this->assertSame('2026-12-09', $user->exchangeRatesAsOf()?->toDateString());
    }

    public function test_exchange_rates_as_of_is_null_for_pln_only(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->monthly()->pln()->create();
        $user->load('subscriptions');

        $this->assertNull($user->exchangeRatesAsOf());
        $this->assertSame(Currency::Pln, $user->subscriptions->first()->currency);
        $this->assertSame(SubscriptionInterval::Monthly, $user->subscriptions->first()->interval);
    }
}
