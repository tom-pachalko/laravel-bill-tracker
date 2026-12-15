# Laravel Bill Tracker

[![CI](https://github.com/tom-pachalko/laravel-bill-tracker/actions/workflows/ci.yml/badge.svg)](https://github.com/tom-pachalko/laravel-bill-tracker/actions/workflows/ci.yml)

A subscription and recurring-bill tracker: know what you pay each month and what is due next—without spreadsheets.

Built as a production-shaped Laravel app with auth, ownership policies, multi-currency totals (NBP rates), scheduled jobs, a custom Docker stack, static analysis, and PHPUnit.

## Screenshots

| Dashboard | Subscriptions | Payment reminder (Mailpit) |
|-----------|---------------|----------------------------|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Subscriptions](docs/screenshots/subscriptions.png) | ![Mailpit reminder](docs/screenshots/mailpit-reminder.png) |

## Features

- **Public landing** with clear CTAs into login / registration
- **Auth (Laravel Breeze)** — register, login, logout, email verification, password reset
- **Subscription CRUD** — create, list, edit, and soft-delete your own bills only
- **Soft deletes** — deleted subscriptions go to Trash (`?trashed=1`) and can be restored; payment history rows are kept
- **CSV import / export** — download active subscriptions or upload the same format (creates tags by name; invalid rows skipped)
- **Multi-currency (PLN / EUR / USD)** — choose currency on each subscription; amounts stay in native currency on lists and payment history
- **NBP exchange rates** — daily Table A mid rates stored locally; dashboard estimated monthly total converted to **PLN** (with a rates-as-of footnote); mid-rate reads go through Cache (`rememberForever`, invalidated by `rates:fetch-nbp`)
- **Money value objects** — `moneyphp/money` for monthly normalization and FX math (no raw bcmath in app code)
- **Mark paid + payment history** — one click records a payment (and catch-up rows for overdue periods), advances `next_payment_on`, and lists history on edit
- **User-owned tags** — many-to-many with subscriptions; tag CRUD, attach on create/edit, filter the list with `?tag=`
- **List filters & search** — GET filters on subscriptions (`q`, currency, interval, due window) plus tag chips; Active/Trash/Export keep the query string; CSV export uses the same active filters; index is paginated (15 per page, query string preserved)
- **Ownership enforcement** — Laravel Policies (`user_id`); other users’ records return 403
- **Form Requests** — validated input including currency enum and index filter query params
- **Dashboard** — estimated monthly total in PLN and upcoming payments
- **Payment reminders** — scheduled command dispatches a per-user event; a queued listener notifies via `PaymentReminderNotification` (mail channel → existing Mailable) when `next_payment_on` is tomorrow (Mailpit locally)
- **JSON API (Sanctum)** — Bearer personal access tokens; login/logout/user + subscription CRUD + mark paid; same Policies and domain logic as the Blade app
- **Panel locale EN ↔ PL** — session switcher in the app nav (`lang/pl.json` + validation/auth lines); default English; landing, API, and reminder mail stay English
- **Seeded demo data** — ready-to-browse subscriptions (mixed currencies), tags, and static EUR/USD rates after migrate + seed

## Stack

| Layer | Choice |
|-------|--------|
| Backend | Laravel 13, PHP 8.5, Eloquent, moneyphp/money |
| UI | Blade, Tailwind CSS, Vite |
| Auth | Laravel Breeze (Blade + PHPUnit); API via Laravel Sanctum (personal access tokens) |
| Database | MySQL 9 |
| Mail | SMTP → Mailpit (local) |
| FX | NBP public API (Table A) → `exchange_rates` |
| Runtime | Custom Docker Compose (nginx, php-fpm, MySQL, Adminer, Mailpit)—not Sail |
| Quality | Laravel Pint, Larastan (PHPStan), PHPMD, PHPUnit |

**Laravel building blocks used on purpose:** routing & `auth`/`verified` middleware, Sanctum personal access tokens (`auth:sanctum`), API Resources, localization (`__()` / `lang/*` + session locale), migrations / factories / seeders, Eloquent relations (`hasMany`, `belongsToMany` + `sync`), SoftDeletes, Form Requests, Policies, Blade layouts & components, flash messages, streamed file downloads, file uploads, DB transactions, query-string list filters, HTTP client (`Http::fake` in tests), Events + queued listeners, database queue, Notifications (mail channel) + Mailables, Cache facade (`CACHE_STORE=database`), Scheduler (`routes/console.php`), Feature + Unit tests.

## Architecture notes

- **Custom Docker Compose** (nginx, php-fpm, MySQL, Adminer, Mailpit)—not Sail—so local ops match a small production-shaped stack.
- **Payment reminders:** Artisan command → `PaymentReminderRequested` → queued listener → `PaymentReminderNotification` (mail) → `PaymentReminderMail`.
- **FX:** NBP rates live in `exchange_rates`; dashboard reads go through `Cache::rememberForever` and are invalidated by `rates:fetch-nbp` / seeder.
- **API auth:** Sanctum personal access tokens (Bearer), not SPA cookie sessions.
- **Locale:** Blade panel EN↔PL via session; landing, API JSON, and reminder mail stay English.

## Prerequisites

- Docker Compose and Make

`laravel-bill-tracker.localhost` resolves to loopback on modern browsers/OS (no hosts file edit required in typical setups).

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

## CSV import / export

On **Subscriptions → Active**: **Export CSV** downloads your active bills; **Import CSV** creates new rows from the same columns (soft-deleted subscriptions are not exported).

```csv
name,amount,currency,interval,next_payment_on,tags
Netflix,49.99,PLN,monthly,2026-12-15,entertainment
GitHub Pro,4.00,USD,monthly,2026-12-11,software|work
```

- `currency`: `PLN` | `EUR` | `USD`
- `interval`: `monthly` | `yearly`
- `tags`: optional names separated by `|` (created for you if missing)
- Invalid rows are skipped; valid rows still import (summary flash + up to 10 notes)

## Exchange rates (NBP)

EUR and USD mid rates are seeded for offline demos, then refreshed from [NBP Table A](https://api.nbp.pl). The scheduler runs `rates:fetch-nbp` daily at **07:00** (before payment reminders at 08:00). Dashboard FX reads use `Cache::rememberForever` on `exchange_rate:{EUR|USD}` (database store in `.env.example`); a successful fetch or seed calls `ExchangeRate::forgetCachedRates()`.

```bash
# Pull latest EUR/USD rates into exchange_rates
make artisan cmd="rates:fetch-nbp"

# Or run the full scheduler loop
make schedule-work
```

## Payment reminders

Subscriptions due **tomorrow** dispatch one `PaymentReminderRequested` event per user. A `ShouldQueue` listener calls `$user->notify(PaymentReminderNotification)` (mail channel wrapping `PaymentReminderMail`) via the **database** queue (`QUEUE_CONNECTION=database` in `.env.example`).

Locally you need **both** the scheduler (or the Artisan command) **and** a queue worker:

```bash
# Terminal A — process queued reminder mail → Mailpit
make queue-work

# Terminal B — dispatch reminders now (demo)
make artisan cmd="subscriptions:send-payment-reminders"

# Or run the scheduler loop (rates 07:00, reminders 08:00)
make schedule-work
```

Inspect messages in [Mailpit](http://localhost:8025). PHPUnit uses `QUEUE_CONNECTION=sync`, so Feature tests do not need a worker.

## API (Sanctum)

Token-authenticated JSON API (Bearer personal access tokens—not SPA cookie auth). Base URL: `http://laravel-bill-tracker.localhost/api`.

| Method | Path | Notes |
|--------|------|--------|
| `POST` | `/login` | email + password → plain-text token (shown once) |
| `POST` | `/logout` | revoke current token (`auth:sanctum`) |
| `GET` | `/user` | authenticated user |
| `GET` | `/subscriptions` | list (filters: `q`, `currency`, `interval`, `due`, `tag`, `page`; active only) |
| `POST` | `/subscriptions` | create (+ optional `tags[]`) |
| `GET` | `/subscriptions/{id}` | show |
| `PUT` | `/subscriptions/{id}` | update |
| `DELETE` | `/subscriptions/{id}` | soft delete |
| `POST` | `/subscriptions/{id}/payments` | mark paid (`payments_created` + updated subscription) |

Postman: import [`docs/postman/Bill_Tracker_API.postman_collection.json`](docs/postman/Bill_Tracker_API.postman_collection.json). Run **Auth → Login** first (token is saved to the collection variable automatically).

```bash
# Login — save the token from the response
curl -s -X POST http://laravel-bill-tracker.localhost/api/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"email":"test@example.com","password":"password"}'

# List subscriptions (replace TOKEN)
curl -s http://laravel-bill-tracker.localhost/api/subscriptions \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer TOKEN'

# Create a subscription
curl -s -X POST http://laravel-bill-tracker.localhost/api/subscriptions \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer TOKEN' \
  -H 'Content-Type: application/json' \
  -d '{"name":"Spotify","amount":"29.99","currency":"EUR","interval":"monthly","next_payment_on":"2026-12-20"}'

# Mark paid
curl -s -X POST http://laravel-bill-tracker.localhost/api/subscriptions/1/payments \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer TOKEN'
```

## Quality and tests

PHPUnit uses in-memory SQLite (`phpunit.xml`). Coverage includes Feature tests for auth gates, CRUD + policies, soft delete / restore, CSV import/export (including filtered export), subscription list filters / search / pagination, tags, mark paid / payment history, Sanctum API auth + subscription CRUD / ownership / mark paid, panel locale switch (EN↔PL), multi-currency validation, NBP fetch (`Http::fake`) including cache invalidation, dashboard PLN totals, and payment-reminder Event / Queue / Notification assertions, plus Unit tests for Money monthly amounts, FX conversion, exchange-rate helpers (including cache hit/forget), and mark-paid catch-up date logic.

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
| `make schedule-work` | Foreground `schedule:work` (dispatches reminder events) |
| `make queue-work` | Foreground `queue:work` (queued mail → Mailpit) |
| `make artisan cmd="…"` | Artisan in the php container |
| `make xdebug-on` / `make xdebug-off` | Toggle Xdebug in the PHP image |

## License

MIT — see [LICENSE](LICENSE).
