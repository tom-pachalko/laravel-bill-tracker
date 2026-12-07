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

```bash
make qa
make test
```

## License

MIT
