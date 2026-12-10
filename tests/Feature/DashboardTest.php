<?php

namespace Tests\Feature;

use App\Enums\SubscriptionInterval;
use App\Models\ExchangeRate;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_the_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_cannot_access_the_dashboard(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_dashboard_shows_empty_state_for_users_without_subscriptions(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('monthlyTotal', '0.00');
        $response->assertViewHas('ratesAsOf', null);
        $response->assertViewHas('subscriptionCount', 0);
        $response->assertSee('0.00 PLN');
        $response->assertDontSee('Rates as of');
        $response->assertSee('You have no subscriptions yet.');
    }

    public function test_dashboard_shows_monthly_total_and_hides_other_users_subscriptions(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'My Netflix',
            'amount' => '49.99',
            'next_payment_on' => now()->addDays(5)->toDateString(),
        ]);

        Subscription::factory()->for($user)->yearly()->create([
            'name' => 'My Adobe',
            'amount' => '120.00',
            'next_payment_on' => now()->addDays(10)->toDateString(),
        ]);

        Subscription::factory()->create([
            'name' => 'Someone Else',
            'amount' => '999.00',
            'interval' => SubscriptionInterval::Monthly,
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('monthlyTotal', '59.99');
        $response->assertViewHas('subscriptionCount', 2);
        $response->assertSee('59.99 PLN');
        $response->assertSee('My Netflix');
        $response->assertSee('My Adobe');
        $response->assertDontSee('Someone Else');
        $response->assertDontSee('Rates as of');
    }

    public function test_dashboard_converts_foreign_currencies_and_shows_rates_footnote(): void
    {
        ExchangeRate::factory()->eur()->create([
            'rate_to_pln' => '4.250000',
            'effective_on' => '2026-12-09',
        ]);

        $user = User::factory()->create();

        Subscription::factory()->for($user)->monthly()->pln()->create([
            'name' => 'PLN Bill',
            'amount' => '10.00',
            'next_payment_on' => now()->addDays(3)->toDateString(),
        ]);

        Subscription::factory()->for($user)->monthly()->eur()->create([
            'name' => 'EUR Bill',
            'amount' => '10.00',
            'next_payment_on' => now()->addDays(4)->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('monthlyTotal', '52.50');
        $response->assertSee('52.50 PLN');
        $response->assertSee('Rates as of 2026-12-09 (NBP)');
        $response->assertSee('EUR Bill');
        $response->assertSee('10.00 EUR');
    }

    public function test_dashboard_upcoming_list_excludes_past_payments_and_is_ordered(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'Past Bill',
            'amount' => '10.00',
            'next_payment_on' => now()->subDay()->toDateString(),
        ]);

        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'Later Bill',
            'amount' => '20.00',
            'next_payment_on' => now()->addDays(10)->toDateString(),
        ]);

        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'Sooner Bill',
            'amount' => '30.00',
            'next_payment_on' => now()->addDays(2)->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('monthlyTotal', '60.00');
        $response->assertViewHas('subscriptionCount', 3);
        $response->assertDontSee('Past Bill');
        $response->assertSeeInOrder(['Sooner Bill', 'Later Bill']);
    }

    public function test_dashboard_shows_review_message_when_all_payments_are_in_the_past(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'Only Past',
            'amount' => '15.00',
            'next_payment_on' => now()->subDays(3)->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('monthlyTotal', '15.00');
        $response->assertViewHas('subscriptionCount', 1);
        $response->assertSee('No upcoming payments from today onward.');
        $response->assertDontSee('Only Past');
    }
}
