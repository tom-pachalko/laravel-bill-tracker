<?php

namespace Database\Seeders;

use App\Models\Subscription;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(ExchangeRateSeeder::class);

        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $user->subscriptions()->withTrashed()->forceDelete();
        $user->tags()->delete();

        $entertainment = Tag::factory()->for($user)->create(['name' => 'entertainment']);
        $software = Tag::factory()->for($user)->create(['name' => 'software']);
        $work = Tag::factory()->for($user)->create(['name' => 'work']);

        $netflix = Subscription::factory()->for($user)->monthly()->create([
            'name' => 'Netflix',
            'amount' => '49.99',
            'next_payment_on' => now()->addDays(5)->toDateString(),
        ]);
        $netflix->tags()->attach($entertainment);

        $spotify = Subscription::factory()->for($user)->monthly()->eur()->create([
            'name' => 'Spotify',
            'amount' => '10.99',
            'next_payment_on' => now()->addDays(12)->toDateString(),
        ]);
        $spotify->tags()->attach($entertainment);

        $adobe = Subscription::factory()->for($user)->yearly()->create([
            'name' => 'Adobe Creative Cloud',
            'amount' => '1299.00',
            'next_payment_on' => now()->addMonths(2)->toDateString(),
        ]);
        $adobe->tags()->attach([$software->id, $work->id]);

        $github = Subscription::factory()->for($user)->monthly()->usd()->create([
            'name' => 'GitHub Pro',
            'amount' => '4.00',
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);
        $github->tags()->attach([$software->id, $work->id]);
    }
}
