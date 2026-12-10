<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_subscriptions(): void
    {
        $this->get(route('subscriptions.index'))->assertRedirect(route('login'));
        $this->get(route('subscriptions.create'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_cannot_access_subscriptions(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('subscriptions.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_user_can_view_their_subscriptions_index(): void
    {
        $user = User::factory()->create();
        $own = Subscription::factory()->for($user)->create(['name' => 'My Netflix']);
        $other = Subscription::factory()->create(['name' => 'Someone Else']);

        $response = $this->actingAs($user)->get(route('subscriptions.index'));

        $response->assertOk();
        $response->assertSee('My Netflix');
        $response->assertDontSee('Someone Else');
        $this->assertNotSame($user->id, $other->user_id);
        $this->assertSame($user->id, $own->user_id);
    }

    public function test_user_can_create_a_subscription(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('subscriptions.store'), [
            'name' => 'Spotify',
            'amount' => '29.99',
            'currency' => Currency::Eur->value,
            'interval' => SubscriptionInterval::Monthly->value,
            'next_payment_on' => now()->addDays(7)->toDateString(),
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('subscriptions.index'));

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'name' => 'Spotify',
            'amount' => '29.99',
            'currency' => Currency::Eur->value,
            'interval' => SubscriptionInterval::Monthly->value,
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('subscriptions.store'), []);

        $response->assertSessionHasErrors(['name', 'amount', 'currency', 'interval', 'next_payment_on']);
    }

    public function test_store_rejects_unsupported_currency(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('subscriptions.store'), [
            'name' => 'Spotify',
            'amount' => '29.99',
            'currency' => 'GBP',
            'interval' => SubscriptionInterval::Monthly->value,
            'next_payment_on' => now()->addDays(7)->toDateString(),
        ]);

        $response->assertSessionHasErrors(['currency']);
    }

    public function test_user_can_update_their_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->monthly()->pln()->create([
            'name' => 'Old Name',
            'amount' => '10.00',
        ]);

        $response = $this->actingAs($user)->put(route('subscriptions.update', $subscription), [
            'name' => 'New Name',
            'amount' => '42.50',
            'currency' => Currency::Usd->value,
            'interval' => SubscriptionInterval::Yearly->value,
            'next_payment_on' => now()->addMonth()->toDateString(),
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('subscriptions.index'));

        $subscription->refresh();

        $this->assertSame('New Name', $subscription->name);
        $this->assertSame('42.50', $subscription->amount);
        $this->assertSame(SubscriptionInterval::Yearly, $subscription->interval);
        $this->assertSame(Currency::Usd, $subscription->currency);
    }

    public function test_user_cannot_update_another_users_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->create([
            'name' => 'Foreign',
        ]);

        $response = $this->actingAs($user)->put(route('subscriptions.update', $subscription), [
            'name' => 'Hacked',
            'amount' => '1.00',
            'currency' => Currency::Pln->value,
            'interval' => SubscriptionInterval::Monthly->value,
            'next_payment_on' => now()->addDays(3)->toDateString(),
        ]);

        $response->assertForbidden();
        $this->assertSame('Foreign', $subscription->fresh()->name);
    }

    public function test_user_can_delete_their_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create();

        $response = $this->actingAs($user)
            ->delete(route('subscriptions.destroy', $subscription));

        $response
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('status', 'Subscription moved to trash.');

        $this->assertSoftDeleted($subscription);
    }

    public function test_user_cannot_delete_another_users_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $response = $this->actingAs($user)
            ->delete(route('subscriptions.destroy', $subscription));

        $response->assertForbidden();
        $this->assertDatabaseHas('subscriptions', ['id' => $subscription->id]);
    }

    public function test_user_cannot_edit_another_users_subscription(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $this->actingAs($user)
            ->get(route('subscriptions.edit', $subscription))
            ->assertForbidden();
    }
}
