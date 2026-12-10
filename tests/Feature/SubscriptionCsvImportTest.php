<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SubscriptionCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_import_subscriptions(): void
    {
        $this->post(route('subscriptions.import'), [
            'file' => UploadedFile::fake()->create('subscriptions.csv', 10, 'text/csv'),
        ])->assertRedirect(route('login'));
    }

    public function test_owner_can_import_subscriptions_and_create_tags(): void
    {
        $user = User::factory()->create();

        $csv = implode("\n", [
            'name,amount,currency,interval,next_payment_on,tags',
            'Netflix,49.99,PLN,monthly,2026-12-15,entertainment',
            'GitHub Pro,4.00,USD,monthly,2026-12-11,software|work',
        ])."\n";

        $file = UploadedFile::fake()->createWithContent('subscriptions.csv', $csv);

        $response = $this->actingAs($user)->post(route('subscriptions.import'), [
            'file' => $file,
        ]);

        $response
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('status', 'Imported 2 subscription(s). Skipped 0 row(s).')
            ->assertSessionMissing('import_errors');

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'name' => 'Netflix',
            'currency' => 'PLN',
        ]);
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'name' => 'GitHub Pro',
            'currency' => 'USD',
        ]);
        $this->assertDatabaseHas('tags', [
            'user_id' => $user->id,
            'name' => 'entertainment',
        ]);
        $this->assertDatabaseHas('tags', [
            'user_id' => $user->id,
            'name' => 'software',
        ]);
        $this->assertDatabaseHas('tags', [
            'user_id' => $user->id,
            'name' => 'work',
        ]);

        $github = Subscription::query()->where('name', 'GitHub Pro')->first();
        $this->assertNotNull($github);
        $this->assertEqualsCanonicalizing(
            ['software', 'work'],
            $github->tags()->pluck('name')->all()
        );
    }

    public function test_invalid_rows_are_skipped_while_valid_rows_are_imported(): void
    {
        $user = User::factory()->create();

        $csv = implode("\n", [
            'name,amount,currency,interval,next_payment_on,tags',
            'Good Sub,10.00,PLN,monthly,2026-12-15,',
            'Bad Currency,10.00,GBP,monthly,2026-12-15,',
            'Also Good,20.00,EUR,yearly,2025-01-01,work',
        ])."\n";

        $response = $this->actingAs($user)->post(route('subscriptions.import'), [
            'file' => UploadedFile::fake()->createWithContent('subscriptions.csv', $csv),
        ]);

        $response
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHas('status', 'Imported 2 subscription(s). Skipped 1 row(s).')
            ->assertSessionHas('import_errors');

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'name' => 'Good Sub',
        ]);
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'name' => 'Also Good',
            'currency' => 'EUR',
        ]);
        $this->assertDatabaseMissing('subscriptions', [
            'user_id' => $user->id,
            'name' => 'Bad Currency',
        ]);
        $this->assertDatabaseHas('tags', [
            'user_id' => $user->id,
            'name' => 'work',
        ]);
    }

    public function test_import_rejects_invalid_csv_header(): void
    {
        $user = User::factory()->create();

        $csv = "foo,bar\nNetflix,49.99\n";

        $response = $this->actingAs($user)->post(route('subscriptions.import'), [
            'file' => UploadedFile::fake()->createWithContent('subscriptions.csv', $csv),
        ]);

        $response
            ->assertRedirect(route('subscriptions.index'))
            ->assertSessionHasErrors(['file']);

        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_import_requires_a_csv_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('subscriptions.import'), [])
            ->assertSessionHasErrors(['file']);
    }
}
