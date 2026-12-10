# Laravel Bill Tracker

A subscription and recurring-bill tracker: know what you pay each month and what is due next—without spreadsheets.

Built as a production-shaped Laravel app with auth, ownership policies, multi-currency totals (NBP rates), scheduled jobs, a custom Docker stack, static analysis, and PHPUnit.

## Features

- **Public landing** with clear CTAs into login / registration
- **Auth (Laravel Breeze)** — register, login, logout, email verification, password reset
- **Subscription CRUD** — create, list, edit, and soft-delete your own bills only
- **Soft deletes** — deleted subscriptions go to Trash (`?trashed=1`) and can be restored; payment history rows are kept
- **CSV import / export** — download active subscriptions or upload the same format (creates tags by name; invalid rows skipped)
- **Multi-currency (PLN / EUR / USD)** — choose currency on each subscription; amounts stay in native currency on lists and payment history
- **NBP exchange rates** — daily Table A mid rates stored locally; dashboard estimated monthly total converted to **PLN** (with a rates-as-of footnote)
- **Money value objects** — `moneyphp/money` for monthly normalization and FX math (no raw bcmath in app code)
- **Mark paid + payment history** — one click records a payment (and catch-up rows for overdue periods), advances `next_payment_on`, and lists history on edit
- **User-owned tags** — many-to-many with subscriptions; tag CRUD, attach on create/edit, filter the list with `?tag=`
- **Ownership enforcement** — Laravel Policies (`user_id`); other users’ records return 403
- **Form Requests** — validated input including currency enum
- **Dashboard** — estimated monthly total in PLN and upcoming payments
- **Payment reminders** — daily scheduled Artisan command emails a digest when `next_payment_on` is tomorrow (captured in Mailpit locally)
- **Seeded demo data** — ready-to-browse subscriptions (mixed currencies), tags, and static EUR/USD rates after migrate + seed

## Stack

| Layer | Choice |
|-------|--------|
| Backend | Laravel 13, PHP 8.5, Eloquent, moneyphp/money |
| UI | Blade, Tailwind CSS, Vite |
| Auth | Laravel Breeze (Blade + PHPUnit) |
| Database | MySQL 9 |
| Mail | SMTP → Mailpit (local) |
| FX | NBP public API (Table A) → `exchange_rates` |
| Runtime | Custom Docker Compose (nginx, php-fpm, MySQL, Adminer, Mailpit)—not Sail |
| Quality | Laravel Pint, Larastan (PHPStan), PHPMD, PHPUnit |

**Laravel building blocks used on purpose:** routing & `auth`/`verified` middleware, migrations / factories / seeders, Eloquent relations (`hasMany`, `belongsToMany` + `sync`), SoftDeletes, Form Requests, Policies, Blade layouts & components, flash messages, streamed file downloads, file uploads, DB transactions, HTTP client (`Http::fake` in tests), Mailables, Scheduler (`routes/console.php`), Feature + Unit tests.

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

EUR and USD mid rates are seeded for offline demos, then refreshed from [NBP Table A](https://api.nbp.pl). The scheduler runs `rates:fetch-nbp` daily at **07:00** (before payment reminders at 08:00).

```bash
# Pull latest EUR/USD rates into exchange_rates
make artisan cmd="rates:fetch-nbp"

# Or run the full scheduler loop
make schedule-work
```

## Payment reminders

Subscriptions due **tomorrow** produce one digest email per user (sync mail—no queue worker in v1).

```bash
# Send reminders immediately (useful for demos)
make artisan cmd="subscriptions:send-payment-reminders"

# Or run the scheduler loop (rates 07:00, reminders 08:00)
make schedule-work
```

Inspect messages in [Mailpit](http://localhost:8025).

## Quality and tests

PHPUnit uses in-memory SQLite (`phpunit.xml`). Coverage includes Feature tests for auth gates, CRUD + policies, soft delete / restore, CSV import/export, tags, mark paid / payment history, multi-currency validation, NBP fetch (`Http::fake`), dashboard PLN totals, and `Mail::fake()` reminder assertions, plus Unit tests for Money monthly amounts, FX conversion, exchange-rate helpers, and mark-paid catch-up date logic.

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
