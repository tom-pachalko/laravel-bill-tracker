<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\SubscriptionInterval;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->randomElement([
                'Netflix',
                'Spotify',
                'YouTube Premium',
                'Adobe Creative Cloud',
                'iCloud+',
                'GitHub Pro',
                'Notion',
                'ChatGPT Plus',
            ]),
            'amount' => fake()->randomFloat(2, 9.99, 299.99),
            'currency' => Currency::Pln,
            'interval' => fake()->randomElement(SubscriptionInterval::cases()),
            'next_payment_on' => fake()->dateTimeBetween('now', '+60 days')->format('Y-m-d'),
        ];
    }

    /**
     * Indicate that the subscription bills monthly.
     */
    public function monthly(): static
    {
        return $this->state(fn (array $attributes) => [
            'interval' => SubscriptionInterval::Monthly,
        ]);
    }

    /**
     * Indicate that the subscription bills yearly.
     */
    public function yearly(): static
    {
        return $this->state(fn (array $attributes) => [
            'interval' => SubscriptionInterval::Yearly,
        ]);
    }

    /**
     * Indicate a PLN subscription.
     */
    public function pln(): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => Currency::Pln,
        ]);
    }

    /**
     * Indicate a EUR subscription.
     */
    public function eur(): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => Currency::Eur,
        ]);
    }

    /**
     * Indicate a USD subscription.
     */
    public function usd(): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => Currency::Usd,
        ]);
    }
}
