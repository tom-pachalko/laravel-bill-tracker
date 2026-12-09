<?php

namespace Tests\Unit;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SubscriptionMarkPaidTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_mark_paid_for_due_today_creates_one_payment_and_advances_monthly(): void
    {
        Carbon::setTestNow('2026-06-15');

        $subscription = Subscription::factory()
            ->for(User::factory())
            ->monthly()
            ->create([
                'amount' => '49.99',
                'currency' => 'PLN',
                'next_payment_on' => '2026-06-15',
            ]);

        $payments = $subscription->markPaid();

        $this->assertCount(1, $payments);
        $this->assertSame('2026-06-15', $payments->first()->covers_on->toDateString());
        $this->assertSame('2026-06-15', $payments->first()->paid_on->toDateString());
        $this->assertSame('49.99', $payments->first()->amount);
        $this->assertSame('PLN', $payments->first()->currency);

        $subscription->refresh();
        $this->assertSame('2026-07-15', $subscription->next_payment_on->toDateString());
        $this->assertTrue($subscription->next_payment_on->gte(Carbon::today()));
        $this->assertCount(1, $subscription->payments);
    }

    public function test_mark_paid_for_future_due_creates_one_payment_and_advances_yearly(): void
    {
        Carbon::setTestNow('2026-03-01');

        $subscription = Subscription::factory()
            ->for(User::factory())
            ->yearly()
            ->create([
                'amount' => '120.00',
                'currency' => 'PLN',
                'next_payment_on' => '2026-04-10',
            ]);

        $payments = $subscription->markPaid();

        $this->assertCount(1, $payments);
        $this->assertSame('2026-04-10', $payments->first()->covers_on->toDateString());

        $subscription->refresh();
        $this->assertSame('2027-04-10', $subscription->next_payment_on->toDateString());
        $this->assertTrue($subscription->next_payment_on->gte(Carbon::today()));
    }

    public function test_mark_paid_catch_up_creates_one_payment_per_overdue_period(): void
    {
        Carbon::setTestNow('2026-06-15');

        $subscription = Subscription::factory()
            ->for(User::factory())
            ->monthly()
            ->create([
                'amount' => '29.00',
                'currency' => 'PLN',
                'next_payment_on' => '2026-03-15',
            ]);

        $payments = $subscription->markPaid();

        $this->assertCount(3, $payments);
        $this->assertSame(
            ['2026-03-15', '2026-04-15', '2026-05-15'],
            $payments->map(fn ($payment) => $payment->covers_on->toDateString())->all()
        );
        $this->assertTrue(
            $payments->every(fn ($payment) => $payment->paid_on->toDateString() === '2026-06-15')
        );

        $subscription->refresh();
        $this->assertSame('2026-06-15', $subscription->next_payment_on->toDateString());
        $this->assertTrue($subscription->next_payment_on->gte(Carbon::today()));
        $this->assertCount(3, $subscription->payments);
    }
}
