<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiSubscriptionPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_cannot_mark_a_subscription_as_paid(): void
    {
        $subscription = Subscription::factory()->create();

        $this->postJson("/api/subscriptions/{$subscription->id}/payments")
            ->assertUnauthorized();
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

        Sanctum::actingAs($user);

        $this->postJson("/api/subscriptions/{$subscription->id}/payments")
            ->assertOk()
            ->assertJsonPath('id', $subscription->id)
            ->assertJsonPath('next_payment_on', '2026-07-15')
            ->assertJsonPath('payments_created', 1);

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

        Sanctum::actingAs($user);

        $this->postJson("/api/subscriptions/{$subscription->id}/payments")
            ->assertForbidden();

        $this->assertDatabaseMissing('subscription_payments', [
            'subscription_id' => $subscription->id,
        ]);
        $this->assertSame('2026-06-15', $subscription->fresh()->next_payment_on->toDateString());
    }
}
