<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
class SubscriptionPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $coversOn = fake()->dateTimeBetween('-60 days', 'now')->format('Y-m-d');

        return [
            'subscription_id' => Subscription::factory(),
            'covers_on' => $coversOn,
            'paid_on' => fake()->dateTimeBetween($coversOn, 'now')->format('Y-m-d'),
            'amount' => fake()->randomFloat(2, 9.99, 299.99),
            'currency' => 'PLN',
        ];
    }
}
