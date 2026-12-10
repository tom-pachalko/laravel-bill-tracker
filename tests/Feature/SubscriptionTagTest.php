<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Models\Subscription;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_sync_tags_when_creating_a_subscription(): void
    {
        $user = User::factory()->create();
        $work = Tag::factory()->for($user)->create(['name' => 'work']);
        $ai = Tag::factory()->for($user)->create(['name' => 'ai']);

        $response = $this->actingAs($user)->post(route('subscriptions.store'), [
            'name' => 'ChatGPT Plus',
            'amount' => '80.00',
            'currency' => Currency::Pln->value,
            'interval' => SubscriptionInterval::Monthly->value,
            'next_payment_on' => now()->addDays(3)->toDateString(),
            'tags' => [$work->id, $ai->id],
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('subscriptions.index'));

        $subscription = Subscription::query()->where('name', 'ChatGPT Plus')->first();

        $this->assertNotNull($subscription);
        $this->assertEqualsCanonicalizing(
            [$work->id, $ai->id],
            $subscription->tags()->pluck('tags.id')->all()
        );
    }

    public function test_user_can_sync_tags_when_updating_a_subscription(): void
    {
        $user = User::factory()->create();
        $keep = Tag::factory()->for($user)->create(['name' => 'keep']);
        $drop = Tag::factory()->for($user)->create(['name' => 'drop']);
        $add = Tag::factory()->for($user)->create(['name' => 'add']);

        $subscription = Subscription::factory()->for($user)->monthly()->create([
            'name' => 'Notion',
            'next_payment_on' => now()->addDays(10)->toDateString(),
        ]);
        $subscription->tags()->attach([$keep->id, $drop->id]);

        $response = $this->actingAs($user)->put(route('subscriptions.update', $subscription), [
            'name' => 'Notion',
            'amount' => $subscription->amount,
            'currency' => Currency::Pln->value,
            'interval' => SubscriptionInterval::Monthly->value,
            'next_payment_on' => now()->addDays(10)->toDateString(),
            'tags' => [$keep->id, $add->id],
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('subscriptions.index'));

        $this->assertEqualsCanonicalizing(
            [$keep->id, $add->id],
            $subscription->fresh()->tags()->pluck('tags.id')->all()
        );
    }

    public function test_user_cannot_attach_another_users_tag(): void
    {
        $user = User::factory()->create();
        $foreignTag = Tag::factory()->create(['name' => 'foreign']);

        $response = $this->actingAs($user)->post(route('subscriptions.store'), [
            'name' => 'Spotify',
            'amount' => '29.99',
            'currency' => Currency::Pln->value,
            'interval' => SubscriptionInterval::Monthly->value,
            'next_payment_on' => now()->addDays(7)->toDateString(),
            'tags' => [$foreignTag->id],
        ]);

        $response->assertSessionHasErrors(['tags.0']);
        $this->assertDatabaseMissing('subscriptions', [
            'user_id' => $user->id,
            'name' => 'Spotify',
        ]);
    }

    public function test_subscription_index_can_filter_by_owned_tag(): void
    {
        $user = User::factory()->create();
        $entertainment = Tag::factory()->for($user)->create(['name' => 'entertainment']);
        $software = Tag::factory()->for($user)->create(['name' => 'software']);

        $netflix = Subscription::factory()->for($user)->create(['name' => 'Netflix']);
        $github = Subscription::factory()->for($user)->create(['name' => 'GitHub Pro']);
        $netflix->tags()->attach($entertainment);
        $github->tags()->attach($software);

        $response = $this->actingAs($user)->get(route('subscriptions.index', [
            'tag' => $entertainment->id,
        ]));

        $response->assertOk();
        $response->assertSee('Netflix');
        $response->assertDontSee('GitHub Pro');
    }

    public function test_subscription_index_shows_empty_list_for_unknown_tag_filter(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->create(['name' => 'Netflix']);

        $response = $this->actingAs($user)->get(route('subscriptions.index', [
            'tag' => 999999,
        ]));

        $response->assertOk();
        $response->assertDontSee('Netflix');
    }
}
