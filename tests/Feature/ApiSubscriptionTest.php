<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Models\Subscription;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_subscriptions(): void
    {
        $this->getJson('/api/subscriptions')->assertUnauthorized();
        $this->postJson('/api/subscriptions', [])->assertUnauthorized();
    }

    public function test_index_returns_only_own_subscriptions(): void
    {
        $user = User::factory()->create();
        $own = Subscription::factory()->for($user)->create(['name' => 'My Netflix']);
        Subscription::factory()->create(['name' => 'Someone Else']);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/subscriptions');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonPath('data.0.name', 'My Netflix')
            ->assertJsonMissing(['name' => 'Someone Else']);
    }

    public function test_index_filters_by_name_query(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->create(['name' => 'Netflix']);
        Subscription::factory()->for($user)->create(['name' => 'Spotify']);

        Sanctum::actingAs($user);

        $this->getJson('/api/subscriptions?q=Spot')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Spotify');
    }

    public function test_index_paginates_results(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->count(16)->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/subscriptions')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 16);
    }

    public function test_user_can_create_a_subscription(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->for($user)->create(['name' => 'Streaming']);

        Sanctum::actingAs($user);

        $payload = [
            'name' => 'Spotify',
            'amount' => '29.99',
            'currency' => Currency::Eur->value,
            'interval' => SubscriptionInterval::Monthly->value,
            'next_payment_on' => now()->addDays(7)->toDateString(),
            'tags' => [$tag->id],
        ];

        $response = $this->postJson('/api/subscriptions', $payload);

        $response
            ->assertCreated()
            ->assertJsonPath('name', 'Spotify')
            ->assertJsonPath('currency', Currency::Eur->value)
            ->assertJsonPath('tags.0.id', $tag->id);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'name' => 'Spotify',
            'amount' => '29.99',
            'currency' => Currency::Eur->value,
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/subscriptions', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'amount', 'currency', 'interval', 'next_payment_on']);
    }

    public function test_user_can_show_their_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create(['name' => 'Notion']);

        Sanctum::actingAs($user);

        $this->getJson("/api/subscriptions/{$subscription->id}")
            ->assertOk()
            ->assertJsonPath('id', $subscription->id)
            ->assertJsonPath('name', 'Notion');
    }

    public function test_user_cannot_show_another_users_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/subscriptions/{$subscription->id}")
            ->assertForbidden();
    }

    public function test_user_can_update_their_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->monthly()->pln()->create([
            'name' => 'Old Name',
            'amount' => '10.00',
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/subscriptions/{$subscription->id}", [
            'name' => 'New Name',
            'amount' => '42.50',
            'currency' => Currency::Usd->value,
            'interval' => SubscriptionInterval::Yearly->value,
            'next_payment_on' => now()->addMonth()->toDateString(),
        ])
            ->assertOk()
            ->assertJsonPath('name', 'New Name')
            ->assertJsonPath('amount', '42.50')
            ->assertJsonPath('currency', Currency::Usd->value)
            ->assertJsonPath('interval', SubscriptionInterval::Yearly->value);

        $subscription->refresh();

        $this->assertSame('New Name', $subscription->name);
        $this->assertSame(Currency::Usd, $subscription->currency);
    }

    public function test_user_cannot_update_another_users_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->create(['name' => 'Foreign']);

        Sanctum::actingAs($user);

        $this->putJson("/api/subscriptions/{$subscription->id}", [
            'name' => 'Hacked',
            'amount' => '1.00',
            'currency' => Currency::Pln->value,
            'interval' => SubscriptionInterval::Monthly->value,
            'next_payment_on' => now()->addDays(3)->toDateString(),
        ])
            ->assertForbidden();

        $this->assertSame('Foreign', $subscription->fresh()->name);
    }

    public function test_user_can_delete_their_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson("/api/subscriptions/{$subscription->id}")
            ->assertNoContent();

        $this->assertSoftDeleted($subscription);
    }

    public function test_user_cannot_delete_another_users_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->create();

        Sanctum::actingAs($user);

        $this->deleteJson("/api/subscriptions/{$subscription->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'deleted_at' => null,
        ]);
    }
}
