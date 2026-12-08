<?php

namespace Tests\Feature;

use App\Mail\PaymentReminderMail;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendPaymentRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_digest_for_subscriptions_due_tomorrow(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $dueTomorrow = Subscription::factory()->for($user)->create([
            'name' => 'Netflix',
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);

        Subscription::factory()->for($user)->create([
            'name' => 'Spotify Today',
            'next_payment_on' => now()->toDateString(),
        ]);

        Subscription::factory()->for($user)->create([
            'name' => 'Adobe Later',
            'next_payment_on' => now()->addDays(2)->toDateString(),
        ]);

        $this->artisan('subscriptions:send-payment-reminders')
            ->assertSuccessful();

        Mail::assertSent(PaymentReminderMail::class, function (PaymentReminderMail $mail) use ($user, $dueTomorrow): bool {
            return $mail->hasTo($user->email)
                && $mail->user->is($user)
                && $mail->subscriptions->count() === 1
                && $mail->subscriptions->first()->is($dueTomorrow);
        });
    }

    public function test_sends_nothing_when_no_subscriptions_are_due_tomorrow(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        Subscription::factory()->for($user)->create([
            'next_payment_on' => now()->toDateString(),
        ]);

        Subscription::factory()->for($user)->create([
            'next_payment_on' => now()->addDays(2)->toDateString(),
        ]);

        $this->artisan('subscriptions:send-payment-reminders')
            ->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_sends_one_mail_per_user_with_only_that_users_subscriptions(): void
    {
        Mail::fake();

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Subscription::factory()->for($userA)->create([
            'name' => 'User A Bill',
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);

        Subscription::factory()->for($userB)->create([
            'name' => 'User B Bill',
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);

        $this->artisan('subscriptions:send-payment-reminders')
            ->assertSuccessful();

        Mail::assertSent(PaymentReminderMail::class, 2);

        Mail::assertSent(PaymentReminderMail::class, function (PaymentReminderMail $mail) use ($userA): bool {
            return $mail->hasTo($userA->email)
                && $mail->subscriptions->every(fn ($subscription) => $subscription->user_id === $userA->id)
                && $mail->subscriptions->contains(fn ($subscription) => $subscription->name === 'User A Bill')
                && ! $mail->subscriptions->contains(fn ($subscription) => $subscription->name === 'User B Bill');
        });

        Mail::assertSent(PaymentReminderMail::class, function (PaymentReminderMail $mail) use ($userB): bool {
            return $mail->hasTo($userB->email)
                && $mail->subscriptions->every(fn ($subscription) => $subscription->user_id === $userB->id);
        });
    }

    public function test_groups_multiple_tomorrow_subscriptions_into_one_mail(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        Subscription::factory()->for($user)->create([
            'name' => 'First',
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);

        Subscription::factory()->for($user)->create([
            'name' => 'Second',
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);

        $this->artisan('subscriptions:send-payment-reminders')
            ->assertSuccessful();

        Mail::assertSent(PaymentReminderMail::class, 1);

        Mail::assertSent(PaymentReminderMail::class, function (PaymentReminderMail $mail) use ($user): bool {
            return $mail->hasTo($user->email)
                && $mail->subscriptions->count() === 2
                && $mail->subscriptions->pluck('name')->sort()->values()->all() === ['First', 'Second'];
        });
    }
}
