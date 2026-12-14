<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Models\Subscription;
use App\Models\Tag;
use App\Models\User;
use App\Services\SubscriptionCsvExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_export_subscriptions(): void
    {
        $this->get(route('subscriptions.export'))
            ->assertRedirect(route('login'));
    }

    public function test_owner_can_export_active_subscriptions_as_csv(): void
    {
        $user = User::factory()->create();
        $software = Tag::factory()->for($user)->create(['name' => 'software']);
        $work = Tag::factory()->for($user)->create(['name' => 'work']);

        $subscription = Subscription::factory()->for($user)->monthly()->pln()->create([
            'name' => 'GitHub Pro',
            'amount' => '16.00',
            'next_payment_on' => '2026-12-20',
        ]);
        $subscription->tags()->attach([$software->id, $work->id]);

        Subscription::factory()->for($user)->create([
            'name' => 'Trashed Bill',
            'amount' => '9.99',
            'currency' => Currency::Eur,
            'interval' => SubscriptionInterval::Yearly,
            'next_payment_on' => '2027-01-01',
        ])->delete();

        Subscription::factory()->create([
            'name' => 'Someone Else',
            'amount' => '99.00',
        ]);

        $response = $this->actingAs($user)->get(route('subscriptions.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString(
            'attachment; filename=subscriptions-',
            (string) $response->headers->get('content-disposition'),
        );

        $csv = $response->streamedContent();

        $this->assertStringContainsString(implode(',', SubscriptionCsvExporter::HEADERS), $csv);
        $this->assertStringContainsString('GitHub Pro', $csv);
        $this->assertStringContainsString('16.00', $csv);
        $this->assertStringContainsString('PLN', $csv);
        $this->assertStringContainsString('monthly', $csv);
        $this->assertStringContainsString('2026-12-20', $csv);
        $this->assertStringContainsString('software|work', $csv);
        $this->assertStringNotContainsString('Trashed Bill', $csv);
        $this->assertStringNotContainsString('Someone Else', $csv);
    }

    public function test_export_honors_currency_filter_and_still_excludes_trash(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'USD Tool',
            'amount' => '9.00',
            'currency' => Currency::Usd,
            'next_payment_on' => '2026-12-20',
        ]);

        Subscription::factory()->for($user)->monthly()->pln()->create([
            'name' => 'PLN Tool',
            'amount' => '20.00',
            'next_payment_on' => '2026-12-21',
        ]);

        Subscription::factory()->for($user)->create([
            'name' => 'Trashed USD',
            'currency' => Currency::Usd,
            'next_payment_on' => '2026-12-22',
        ])->delete();

        $response = $this->actingAs($user)->get(route('subscriptions.export', [
            'currency' => Currency::Usd->value,
        ]));

        $response->assertOk();

        $csv = $response->streamedContent();

        $this->assertStringContainsString('USD Tool', $csv);
        $this->assertStringNotContainsString('PLN Tool', $csv);
        $this->assertStringNotContainsString('Trashed USD', $csv);
    }

    public function test_export_honors_name_search_filter(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->for($user)->create(['name' => 'Adobe Creative Cloud']);
        Subscription::factory()->for($user)->create(['name' => 'Spotify']);

        $csv = $this->actingAs($user)
            ->get(route('subscriptions.export', ['q' => 'Adobe']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Adobe Creative Cloud', $csv);
        $this->assertStringNotContainsString('Spotify', $csv);
    }
}
