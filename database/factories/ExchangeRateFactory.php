<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExchangeRate>
 */
class ExchangeRateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'currency' => fake()->randomElement(Currency::foreign()),
            'rate_to_pln' => fake()->randomFloat(6, 3.5, 5.0),
            'effective_on' => fake()->dateTimeBetween('-14 days', 'now')->format('Y-m-d'),
        ];
    }

    /**
     * Indicate an EUR rate.
     */
    public function eur(): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => Currency::Eur,
        ]);
    }

    /**
     * Indicate a USD rate.
     */
    public function usd(): static
    {
        return $this->state(fn (array $attributes) => [
            'currency' => Currency::Usd,
        ]);
    }
}
