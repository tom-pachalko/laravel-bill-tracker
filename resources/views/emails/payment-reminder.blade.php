<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment reminder for tomorrow</title>
</head>
<body style="font-family: ui-sans-serif, system-ui, sans-serif; color: #111827; line-height: 1.5;">
    <p>Hi {{ $user->name }},</p>

    <p>You have {{ $subscriptions->count() }} subscription payment(s) due tomorrow:</p>

    <ul>
        @foreach ($subscriptions as $subscription)
            <li>
                <strong>{{ $subscription->name }}</strong>
                — {{ $subscription->amount }} {{ $subscription->currency->value }}
                ({{ $subscription->interval->value }})
                on {{ $subscription->next_payment_on->format('Y-m-d') }}
            </li>
        @endforeach
    </ul>

    <p>Open the app to review your subscriptions.</p>
</body>
</html>
