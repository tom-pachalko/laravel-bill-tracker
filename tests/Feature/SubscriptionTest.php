<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_have_many_subscriptions(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->count(3)->for($user)->create();

        $this->assertCount(3, $user->subscriptions);
        $this->assertTrue($user->subscriptions->every(
            fn (Subscription $subscription) => $subscription->user_id === $user->id
        ));
    }

    public function test_subscription_belongs_to_a_user(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create();

        $this->assertTrue($subscription->user->is($user));
    }

    public function test_factory_persists_enum_interval_and_currency_default(): void
    {
        $subscription = Subscription::factory()->monthly()->create([
            'amount' => '16.00',
        ]);

        $this->assertSame(SubscriptionInterval::Monthly, $subscription->interval);
        $this->assertSame(Currency::Pln, $subscription->currency);
        $this->assertSame('16.00', $subscription->amount);
    }
}
