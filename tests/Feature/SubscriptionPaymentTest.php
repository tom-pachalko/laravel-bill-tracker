<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SubscriptionPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guests_cannot_mark_a_subscription_as_paid(): void
    {
        $subscription = Subscription::factory()->create();

        $this->post(route('subscriptions.payments.store', $subscription))
            ->assertRedirect(route('login'));
    }

    public function test_owner_can_mark_subscription_as_paid(): void
    {
        Carbon::setTestNow('2026-06-15');

        $user = User::factory()->create();
        $subscription = Subscription::factory()
            ->for($user)
            ->monthly()
            ->create([
                'amount' => '49.99',
                'currency' => 'PLN',
                'next_payment_on' => '2026-06-15',
            ]);

        $response = $this->actingAs($user)
            ->from(route('subscriptions.index'))
            ->post(route('subscriptions.payments.store', $subscription));

        $response
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('status', 'Payment recorded.');

        $subscription->refresh();
        $payment = $subscription->payments()->first();

        $this->assertNotNull($payment);
        $this->assertSame('2026-06-15', $payment->covers_on->toDateString());
        $this->assertSame('2026-06-15', $payment->paid_on->toDateString());
        $this->assertSame('49.99', $payment->amount);
        $this->assertSame('PLN', $payment->currency);
        $this->assertSame('2026-07-15', $subscription->next_payment_on->toDateString());
    }

    public function test_user_cannot_mark_another_users_subscription_as_paid(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->monthly()->create([
            'next_payment_on' => '2026-06-15',
        ]);

        $response = $this->actingAs($user)
            ->post(route('subscriptions.payments.store', $subscription));

        $response->assertForbidden();
        $this->assertDatabaseMissing('subscription_payments', [
            'subscription_id' => $subscription->id,
        ]);
        $this->assertSame('2026-06-15', $subscription->fresh()->next_payment_on->toDateString());
    }

    public function test_edit_page_shows_payment_history(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create();

        SubscriptionPayment::factory()->for($subscription)->create([
            'covers_on' => '2026-05-10',
            'paid_on' => '2026-05-11',
            'amount' => '19.99',
            'currency' => 'PLN',
        ]);

        $response = $this->actingAs($user)
            ->get(route('subscriptions.edit', $subscription));

        $response->assertOk();
        $response->assertSee('Payment history');
        $response->assertSee('2026-05-10');
        $response->assertSee('2026-05-11');
        $response->assertSee('19.99');
        $response->assertSee('PLN');
        $response->assertDontSee('No payments recorded yet.');
    }

    public function test_edit_page_shows_empty_payment_history(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create();

        $response = $this->actingAs($user)
            ->get(route('subscriptions.edit', $subscription));

        $response->assertOk();
        $response->assertSee('No payments recorded yet.');
    }
}
