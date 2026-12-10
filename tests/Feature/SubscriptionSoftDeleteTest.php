<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_trashed_subscription_is_hidden_from_active_index_and_shown_in_trash(): void
    {
        $user = User::factory()->create();
        $active = Subscription::factory()->for($user)->create(['name' => 'Active Bill']);
        $trashed = Subscription::factory()->for($user)->create(['name' => 'Trashed Bill']);
        $trashed->delete();

        $activeIndex = $this->actingAs($user)->get(route('subscriptions.index'));
        $activeIndex->assertOk();
        $activeIndex->assertSee('Active Bill');
        $activeIndex->assertDontSee('Trashed Bill');

        $trashIndex = $this->actingAs($user)->get(route('subscriptions.index', ['trashed' => 1]));
        $trashIndex->assertOk();
        $trashIndex->assertSee('Trashed Bill');
        $trashIndex->assertDontSee('Active Bill');
        $trashIndex->assertSee('Restore');

        $this->assertNotSoftDeleted($active);
        $this->assertSoftDeleted($trashed);
    }

    public function test_owner_can_restore_a_trashed_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create(['name' => 'Restorable']);
        $subscription->delete();

        $response = $this->actingAs($user)
            ->post(route('subscriptions.restore', $subscription));

        $response
            ->assertRedirect(route('subscriptions.index', ['trashed' => 1]))
            ->assertSessionHas('status', 'Subscription restored.');

        $this->assertNotSoftDeleted($subscription->fresh());
        $this->actingAs($user)
            ->get(route('subscriptions.index'))
            ->assertSee('Restorable');
    }

    public function test_user_cannot_restore_another_users_trashed_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->create(['name' => 'Foreign Trash']);
        $subscription->delete();

        $response = $this->actingAs($user)
            ->post(route('subscriptions.restore', $subscription));

        $response->assertForbidden();
        $this->assertSoftDeleted($subscription->fresh());
    }

    public function test_guests_cannot_restore_subscriptions(): void
    {
        $subscription = Subscription::factory()->create();
        $subscription->delete();

        $this->post(route('subscriptions.restore', $subscription))
            ->assertRedirect(route('login'));
    }

    public function test_trashed_subscription_is_excluded_from_dashboard_totals(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->for($user)->monthly()->pln()->create([
            'name' => 'Alive Bill',
            'amount' => '10.00',
            'next_payment_on' => now()->addDays(2)->toDateString(),
        ]);

        $trashed = Subscription::factory()->for($user)->monthly()->pln()->create([
            'name' => 'Gone Bill',
            'amount' => '90.00',
            'next_payment_on' => now()->addDays(3)->toDateString(),
        ]);
        $trashed->delete();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('monthlyTotal', '10.00');
        $response->assertViewHas('subscriptionCount', 1);
        $response->assertSee('Alive Bill');
        $response->assertDontSee('Gone Bill');
    }

    public function test_soft_deleting_a_subscription_keeps_payment_history_rows(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create();

        SubscriptionPayment::factory()->for($subscription)->create([
            'covers_on' => '2026-05-01',
            'paid_on' => '2026-05-02',
            'amount' => '25.00',
            'currency' => 'PLN',
        ]);

        $this->actingAs($user)
            ->delete(route('subscriptions.destroy', $subscription))
            ->assertRedirect(route('subscriptions.index'));

        $this->assertSoftDeleted($subscription);
        $this->assertDatabaseHas('subscription_payments', [
            'subscription_id' => $subscription->id,
            'amount' => '25.00',
        ]);
    }
}
