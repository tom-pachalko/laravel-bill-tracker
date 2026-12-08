<?php

namespace Database\Seeders;

use App\Models\Subscription;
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
        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $user->subscriptions()->delete();

        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'Netflix',
            'amount' => '49.99',
            'next_payment_on' => now()->addDays(5)->toDateString(),
        ]);

        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'Spotify',
            'amount' => '29.99',
            'next_payment_on' => now()->addDays(12)->toDateString(),
        ]);

        Subscription::factory()->for($user)->yearly()->create([
            'name' => 'Adobe Creative Cloud',
            'amount' => '1299.00',
            'next_payment_on' => now()->addMonths(2)->toDateString(),
        ]);

        Subscription::factory()->for($user)->monthly()->create([
            'name' => 'GitHub Pro',
            'amount' => '16.00',
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);
    }
}
