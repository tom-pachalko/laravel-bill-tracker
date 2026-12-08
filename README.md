# Laravel Bill Tracker

Track recurring subscriptions and upcoming payments. Built with Laravel 13, Blade, and Tailwind CSS.

## Local development

```bash
make up
make artisan cmd="key:generate"
make artisan cmd="migrate"
```

- App: [http://laravel-bill-tracker.localhost](http://laravel-bill-tracker.localhost)
- Adminer: [http://localhost:8081](http://localhost:8081)
- Mailpit: [http://localhost:8025](http://localhost:8025)

List all Make targets:

```bash
make help
```

## Payment reminders (Mail + scheduler)

Subscriptions with `next_payment_on` equal to **tomorrow** trigger a digest email to the owner. Mail is sent synchronously to Mailpit (no queue worker).

Preview captured mail:

- UI: [http://localhost:8025](http://localhost:8025)

Run the Laravel scheduler inside Docker (checks due tasks every minute; reminders are registered for `08:00`):

```bash
make schedule-work
```

One-shot options for a manual demo:

```bash
make artisan cmd="schedule:run"
make artisan cmd="subscriptions:send-payment-reminders"
```

## Quality and tests

Static analysis and style are gated by Make. PHPUnit uses SQLite in memory (`phpunit.xml`).

| Target | Purpose |
|--------|---------|
| `make pint` | Laravel Pint check (no file writes) |
| `make pint-fix` | Apply Pint fixes |
| `make phpstan` | Larastan / PHPStan (level 5) |
| `make phpmd` | PHPMD (`phpmd.xml`) |
| `make qa` | Gate: Pint `--test` + PHPStan + PHPMD |
| `make test` | All PHPUnit suites |
| `make test-unit` | Unit suite only |
| `make test-coverage` | HTML coverage under `coverage/` (PCOV; gitignored) |
| `make schedule-work` | Foreground `schedule:work` (payment reminders) |

```bash
make qa
make test
```

## License

MIT
