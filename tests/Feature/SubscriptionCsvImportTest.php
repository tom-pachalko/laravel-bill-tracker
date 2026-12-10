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
}
