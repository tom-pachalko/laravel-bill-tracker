<?php

namespace Tests\Feature;

use App\Events\PaymentReminderRequested;
use App\Listeners\SendPaymentReminderMail;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\PaymentReminderNotification;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendPaymentRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatches_digest_for_subscriptions_due_tomorrow(): void
    {
        Event::fake([PaymentReminderRequested::class]);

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

        Event::assertDispatched(PaymentReminderRequested::class, function (PaymentReminderRequested $event) use ($user, $dueTomorrow): bool {
            return $event->user->is($user)
                && $event->subscriptions->count() === 1
                && $event->subscriptions->first()->is($dueTomorrow);
        });
    }

    public function test_dispatches_nothing_when_no_subscriptions_are_due_tomorrow(): void
    {
        Event::fake([PaymentReminderRequested::class]);

        $user = User::factory()->create();

        Subscription::factory()->for($user)->create([
            'next_payment_on' => now()->toDateString(),
        ]);

        Subscription::factory()->for($user)->create([
            'next_payment_on' => now()->addDays(2)->toDateString(),
        ]);

        $this->artisan('subscriptions:send-payment-reminders')
            ->assertSuccessful();

        Event::assertNotDispatched(PaymentReminderRequested::class);
    }

    public function test_dispatches_one_event_per_user_with_only_that_users_subscriptions(): void
    {
        Event::fake([PaymentReminderRequested::class]);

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

        Event::assertDispatched(PaymentReminderRequested::class, 2);

        Event::assertDispatched(PaymentReminderRequested::class, function (PaymentReminderRequested $event) use ($userA): bool {
            return $event->user->is($userA)
                && $event->subscriptions->every(fn ($subscription) => $subscription->user_id === $userA->id)
                && $event->subscriptions->contains(fn ($subscription) => $subscription->name === 'User A Bill')
                && ! $event->subscriptions->contains(fn ($subscription) => $subscription->name === 'User B Bill');
        });

        Event::assertDispatched(PaymentReminderRequested::class, function (PaymentReminderRequested $event) use ($userB): bool {
            return $event->user->is($userB)
                && $event->subscriptions->every(fn ($subscription) => $subscription->user_id === $userB->id);
        });
    }

    public function test_groups_multiple_tomorrow_subscriptions_into_one_event(): void
    {
        Event::fake([PaymentReminderRequested::class]);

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

        Event::assertDispatched(PaymentReminderRequested::class, 1);

        Event::assertDispatched(PaymentReminderRequested::class, function (PaymentReminderRequested $event) use ($user): bool {
            return $event->user->is($user)
                && $event->subscriptions->count() === 2
                && $event->subscriptions->pluck('name')->sort()->values()->all() === ['First', 'Second'];
        });
    }

    public function test_queues_mail_listener_for_due_subscriptions(): void
    {
        Queue::fake();

        $user = User::factory()->create();

        Subscription::factory()->for($user)->create([
            'name' => 'Netflix',
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);

        $this->artisan('subscriptions:send-payment-reminders')
            ->assertSuccessful();

        Queue::assertPushed(CallQueuedListener::class, function (CallQueuedListener $job): bool {
            return $job->class === SendPaymentReminderMail::class;
        });
    }

    public function test_listener_sends_digest_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $dueTomorrow = Subscription::factory()->for($user)->create([
            'name' => 'Netflix',
            'next_payment_on' => now()->addDay()->toDateString(),
        ]);

        $listener = new SendPaymentReminderMail;
        $listener->handle(new PaymentReminderRequested($user, Subscription::query()->whereKey($dueTomorrow->id)->get()));

        Notification::assertSentTo(
            $user,
            PaymentReminderNotification::class,
            function (PaymentReminderNotification $notification) use ($user, $dueTomorrow): bool {
                return $notification->user->is($user)
                    && $notification->subscriptions->count() === 1
                    && $notification->subscriptions->first()->is($dueTomorrow);
            }
        );
    }
}
