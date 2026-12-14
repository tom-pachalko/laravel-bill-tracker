<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Filters\SubscriptionIndexFilters;
use App\Models\Subscription;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SubscriptionIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_filters_by_partial_name_for_owned_subscriptions_only(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Subscription::factory()->for($user)->create(['name' => 'Netflix Family']);
        Subscription::factory()->for($user)->create(['name' => 'Spotify']);
        Subscription::factory()->for($other)->create(['name' => 'Netflix Duo']);

        $response = $this->actingAs($user)->get(route('subscriptions.index', [
            'q' => 'Netflix',
        ]));

        $response->assertOk();
        $response->assertSee('Netflix Family');
        $response->assertDontSee('Spotify');
        $response->assertDontSee('Netflix Duo');
    }

    public function test_index_filters_by_currency_and_interval(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->for($user)->monthly()->pln()->create(['name' => 'PLN Monthly']);
        Subscription::factory()->for($user)->yearly()->create([
            'name' => 'EUR Yearly',
            'currency' => Currency::Eur,
        ]);
        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'USD Monthly',
            'currency' => Currency::Usd,
        ]);

        $byCurrency = $this->actingAs($user)->get(route('subscriptions.index', [
            'currency' => Currency::Usd->value,
        ]));
        $byCurrency->assertOk();
        $byCurrency->assertSee('USD Monthly');
        $byCurrency->assertDontSee('PLN Monthly');
        $byCurrency->assertDontSee('EUR Yearly');

        $byInterval = $this->actingAs($user)->get(route('subscriptions.index', [
            'interval' => SubscriptionInterval::Yearly->value,
        ]));
        $byInterval->assertOk();
        $byInterval->assertSee('EUR Yearly');
        $byInterval->assertDontSee('PLN Monthly');
        $byInterval->assertDontSee('USD Monthly');
    }

    public function test_index_filters_by_due_overdue_and_next_seven_days(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15'));

        $user = User::factory()->create();

        Subscription::factory()->for($user)->create([
            'name' => 'Overdue Bill',
            'next_payment_on' => '2026-06-10',
        ]);
        Subscription::factory()->for($user)->create([
            'name' => 'Due Soon',
            'next_payment_on' => '2026-06-18',
        ]);
        Subscription::factory()->for($user)->create([
            'name' => 'Later Bill',
            'next_payment_on' => '2026-07-20',
        ]);

        $overdue = $this->actingAs($user)->get(route('subscriptions.index', [
            'due' => SubscriptionIndexFilters::DUE_OVERDUE,
        ]));
        $overdue->assertOk();
        $overdue->assertSee('Overdue Bill');
        $overdue->assertDontSee('Due Soon');
        $overdue->assertDontSee('Later Bill');

        $nextSeven = $this->actingAs($user)->get(route('subscriptions.index', [
            'due' => SubscriptionIndexFilters::DUE_NEXT_7,
        ]));
        $nextSeven->assertOk();
        $nextSeven->assertSee('Due Soon');
        $nextSeven->assertDontSee('Overdue Bill');
        $nextSeven->assertDontSee('Later Bill');

        Carbon::setTestNow();
    }

    public function test_index_combines_name_search_with_tag_filter(): void
    {
        $user = User::factory()->create();
        $work = Tag::factory()->for($user)->create(['name' => 'work']);
        $fun = Tag::factory()->for($user)->create(['name' => 'fun']);

        $github = Subscription::factory()->for($user)->create(['name' => 'GitHub Pro']);
        $gitlab = Subscription::factory()->for($user)->create(['name' => 'GitLab']);
        $netflix = Subscription::factory()->for($user)->create(['name' => 'Netflix']);

        $github->tags()->attach($work);
        $gitlab->tags()->attach($work);
        $netflix->tags()->attach($fun);

        $response = $this->actingAs($user)->get(route('subscriptions.index', [
            'q' => 'Git',
            'tag' => $work->id,
        ]));

        $response->assertOk();
        $response->assertSee('GitHub Pro');
        $response->assertSee('GitLab');
        $response->assertDontSee('Netflix');
    }

    public function test_index_rejects_invalid_filter_enums(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('subscriptions.index'))
            ->get(route('subscriptions.index', [
                'currency' => 'GBP',
                'interval' => 'weekly',
                'due' => 'next_year',
            ]))
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHasErrors(['currency', 'interval', 'due']);
    }

    public function test_index_paginates_results_and_preserves_filters_in_links(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 16) as $day) {
            Subscription::factory()->for($user)->create([
                'name' => sprintf('Bill %02d', $day),
                'next_payment_on' => sprintf('2026-07-%02d', $day),
            ]);
        }

        $page1 = $this->actingAs($user)->get(route('subscriptions.index', [
            'q' => 'Bill',
        ]));

        $page1->assertOk();
        $page1->assertSee('Bill 01');
        $page1->assertSee('Bill 15');
        $page1->assertDontSee('Bill 16');
        $page1->assertSee('page=2', false);
        $page1->assertSee('q=Bill', false);

        $page2 = $this->actingAs($user)->get(route('subscriptions.index', [
            'q' => 'Bill',
            'page' => 2,
        ]));

        $page2->assertOk();
        $page2->assertSee('Bill 16');
        $page2->assertDontSee('Bill 01');
    }
}
