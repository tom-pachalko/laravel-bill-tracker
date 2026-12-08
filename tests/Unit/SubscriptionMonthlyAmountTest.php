<?php

namespace Tests\Unit;

use App\Enums\SubscriptionInterval;
use App\Models\Subscription;
use PHPUnit\Framework\TestCase;

class SubscriptionMonthlyAmountTest extends TestCase
{
    public function test_monthly_subscription_returns_the_same_amount(): void
    {
        $subscription = new Subscription([
            'amount' => '49.99',
            'interval' => SubscriptionInterval::Monthly,
        ]);

        $this->assertSame('49.99', $subscription->monthlyAmount());
    }

    public function test_yearly_subscription_is_divided_by_twelve(): void
    {
        $subscription = new Subscription([
            'amount' => '120.00',
            'interval' => SubscriptionInterval::Yearly,
        ]);

        $this->assertSame('10.00', $subscription->monthlyAmount());
    }
}
