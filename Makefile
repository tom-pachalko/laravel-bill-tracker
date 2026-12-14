COMPOSE := docker compose
PHP     := $(COMPOSE) exec php
NODE    := $(COMPOSE) run --rm --entrypoint npm node
ENV_FILE := .env
XDEBUG_INI := docker/php/conf.d/99-xdebug.ini

.DEFAULT_GOAL := help

.PHONY: help up start down stop build restart \
	xdebug-on xdebug-off xdebug-status \
	frontend npm-dev \
	pint pint-fix phpstan phpmd qa \
	test test-unit test-coverage \
	schedule-work queue-work \
	artisan composer php shell

help: ## Show available targets
	@awk 'BEGIN {FS = ":.*##"} /^[a-zA-Z_-]+:.*##/ {printf "  %-18s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

up start: ## Start the Docker stack
	@test -f $(ENV_FILE) || cp .env.example $(ENV_FILE)
	$(COMPOSE) up -d --build

down stop: ## Stop the Docker stack
	$(COMPOSE) down

build: ## Rebuild images
	$(COMPOSE) build

restart: ## Restart all services
	$(COMPOSE) restart

xdebug-on: ## Enable Xdebug (xdebug.mode=debug) and restart php
	sed -i 's/^xdebug\.mode=.*/xdebug.mode=debug/' $(XDEBUG_INI)
	$(COMPOSE) restart php
	@echo "Xdebug enabled (mode=debug). Listen on port 9003 in the IDE."

xdebug-off: ## Disable Xdebug (xdebug.mode=off) and restart php
	sed -i 's/^xdebug\.mode=.*/xdebug.mode=off/' $(XDEBUG_INI)
	$(COMPOSE) restart php
	@echo "Xdebug disabled (mode=off)."

xdebug-status: ## Show xdebug.mode inside the php container
	@$(PHP) php -r 'echo "xdebug.mode=" . ini_get("xdebug.mode") . PHP_EOL;'


frontend: ## Install JS deps and run production build
	$(NODE) ci
	$(NODE) run build

npm-dev: ## Run Vite dev server (foreground)
	$(COMPOSE) run --rm --service-ports --entrypoint npm node run dev

pint: ## Check code style with Laravel Pint (no writes)
	$(PHP) vendor/bin/pint --test

pint-fix: ## Fix code style with Laravel Pint
	$(PHP) vendor/bin/pint

phpstan: ## Run Larastan / PHPStan
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G

phpmd: ## Run PHPMD (--no-cache avoids stale PDepend metrics in /tmp)
	$(PHP) vendor/bin/phpmd analyze app --format text --ruleset phpmd.xml --no-cache

qa: ## Gate: Pint --test + PHPStan + PHPMD
	$(PHP) vendor/bin/pint --test
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G
	$(PHP) vendor/bin/phpmd analyze app --format text --ruleset phpmd.xml --no-cache

test: ## Run all PHPUnit tests
	$(PHP) php artisan test

test-unit: ## Run Unit test suite only
	$(PHP) php artisan test --testsuite=Unit

test-coverage: ## Run tests with coverage report (PCOV)
	$(PHP) php artisan test --coverage-html=coverage

schedule-work: ## Run the scheduler loop (dispatches reminder events → jobs table)
	$(PHP) php artisan schedule:work

queue-work: ## Process queued jobs (payment reminder mail → Mailpit)
	$(PHP) php artisan queue:work

artisan: ## Run artisan, e.g. make artisan cmd="migrate"
	@test -n "$(cmd)" || (echo 'Usage: make artisan cmd="migrate"' && exit 1)
	$(PHP) php artisan $(cmd)

composer: ## Run composer, e.g. make composer cmd="install"
	@test -n "$(cmd)" || (echo 'Usage: make composer cmd="install"' && exit 1)
	$(PHP) composer $(cmd)

php: ## Run php, e.g. make php cmd="-v"
	@test -n "$(cmd)" || (echo 'Usage: make php cmd="-v"' && exit 1)
	$(PHP) php $(cmd)

shell: ## Open a bash shell in the php container
	$(COMPOSE) exec php bash
