<?php

namespace Tests\Unit;

use App\Enums\SubscriptionInterval;
use App\Models\Subscription;
use App\Support\MoneyFactory;
use PHPUnit\Framework\TestCase;

class SubscriptionMonthlyAmountTest extends TestCase
{
    public function test_monthly_subscription_returns_the_same_amount(): void
    {
        $subscription = new Subscription([
            'amount' => '49.99',
            'currency' => 'PLN',
            'interval' => SubscriptionInterval::Monthly,
        ]);

        $this->assertTrue(
            $subscription->monthlyAmount()->equals(MoneyFactory::of('49.99', 'PLN'))
        );
    }

    public function test_yearly_subscription_is_divided_by_twelve(): void
    {
        $subscription = new Subscription([
            'amount' => '120.00',
            'currency' => 'PLN',
            'interval' => SubscriptionInterval::Yearly,
        ]);

        $this->assertTrue(
            $subscription->monthlyAmount()->equals(MoneyFactory::of('10.00', 'PLN'))
        );
    }
}
