# Laravel Bill Tracker

A subscription and recurring-bill tracker: know what you pay each month and what is due next—without spreadsheets.

Built as a production-shaped Laravel app with auth, ownership policies, scheduled email reminders, a custom Docker stack, static analysis, and PHPUnit.

## Features

- **Public landing** with clear CTAs into login / registration
- **Auth (Laravel Breeze)** — register, login, logout, email verification, password reset
- **Subscription CRUD** — create, list, edit, and delete your own bills only
- **Mark paid + payment history** — one click records a payment (and catch-up rows for overdue periods), advances `next_payment_on`, and lists history on edit
- **User-owned tags** — many-to-many with subscriptions; tag CRUD, attach on create/edit, filter the list with `?tag=`
- **Ownership enforcement** — Laravel Policies (`user_id`); other users’ records return 403
- **Form Requests** — validated input; currency fixed to **PLN** in the MVP
- **Dashboard** — estimated monthly total (yearly amounts ÷ 12 via bcmath) and upcoming payments
- **Payment reminders** — daily scheduled Artisan command emails a digest when `next_payment_on` is tomorrow (captured in Mailpit locally)
- **Seeded demo data** — ready-to-browse subscriptions and tags after migrate + seed

## Stack

| Layer | Choice |
|-------|--------|
| Backend | Laravel 13, PHP 8.5, Eloquent |
| UI | Blade, Tailwind CSS, Vite |
| Auth | Laravel Breeze (Blade + PHPUnit) |
| Database | MySQL 9 |
| Mail | SMTP → Mailpit (local) |
| Runtime | Custom Docker Compose (nginx, php-fpm, MySQL, Adminer, Mailpit)—not Sail |
| Quality | Laravel Pint, Larastan (PHPStan), PHPMD, PHPUnit |

**Laravel building blocks used on purpose:** routing & `auth`/`verified` middleware, migrations / factories / seeders, Eloquent relations (`hasMany`, `belongsToMany` + `sync`), Form Requests, Policies, Blade layouts & components, flash messages, DB transactions, Mailables, Scheduler (`routes/console.php`), Feature + Unit tests.

## Quick start

```bash
make up
make artisan cmd="key:generate"
make artisan cmd="migrate --seed"
make frontend
```

| Service | URL |
|---------|-----|
| App | [http://laravel-bill-tracker.localhost](http://laravel-bill-tracker.localhost) |
| Adminer | [http://localhost:8081](http://localhost:8081) |
| Mailpit | [http://localhost:8025](http://localhost:8025) |

```bash
make help
```

### Demo account

After seeding:

- **Email:** `test@example.com`
- **Password:** `password`

## Payment reminders

Subscriptions due **tomorrow** produce one digest email per user (sync mail—no queue worker in v1).

```bash
# Send reminders immediately (useful for demos)
make artisan cmd="subscriptions:send-payment-reminders"

# Or run the scheduler loop (registered daily at 08:00)
make schedule-work
```

Inspect messages in [Mailpit](http://localhost:8025).

## Quality and tests

PHPUnit uses in-memory SQLite (`phpunit.xml`). Coverage includes Feature tests for auth gates, CRUD + policies, tags, mark paid / payment history, validation, dashboard aggregations, and `Mail::fake()` reminder assertions, plus Unit tests for monthly amount normalization and mark-paid catch-up date logic.

```bash
make qa
make test
```

| Target | Purpose |
|--------|---------|
| `make up` / `make down` | Start / stop the Docker stack |
| `make frontend` | npm ci + production Vite build |
| `make pint` / `make pint-fix` | Pint check / autofix |
| `make phpstan` / `make phpmd` | Static analysis |
| `make qa` | Pint `--test` + PHPStan + PHPMD |
| `make test` / `make test-unit` | PHPUnit (all / Unit suite) |
| `make test-coverage` | HTML coverage under `coverage/` (PCOV) |
| `make schedule-work` | Foreground `schedule:work` |
| `make artisan cmd="…"` | Artisan in the php container |
| `make xdebug-on` / `make xdebug-off` | Toggle Xdebug in the PHP image |

## License

MIT
