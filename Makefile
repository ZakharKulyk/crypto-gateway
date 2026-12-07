DOCKER ?= docker
COMPOSE ?= $(DOCKER) compose

PREPARE_LARAVEL = if [ ! -f .env ]; then cp .env.example .env; fi; \
	composer install --no-interaction --prefer-dist; \
	php artisan config:clear; \
	if ! grep -q '^APP_KEY=.*[[:alnum:]]' .env; then php artisan key:generate --no-interaction; fi

.DEFAULT_GOAL := up
.PHONY: up build test test-php test-go down

up: build
	$(COMPOSE) up -d --wait --wait-timeout 120 mysql redis
	$(COMPOSE) run --rm --no-deps -T php sh -ec "$(PREPARE_LARAVEL); php artisan migrate --force"
	$(COMPOSE) up -d --wait --wait-timeout 120

build:
	$(COMPOSE) build

test: test-php test-go

test-php:
	$(COMPOSE) run --build --rm --no-deps -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: php sh -ec "$(PREPARE_LARAVEL); php artisan test"

test-go:
	$(DOCKER) run --rm --mount "type=bind,source=$(CURDIR)/go-rates,target=/app,readonly" --workdir /app golang:1.26-alpine go test ./...

down:
	$(COMPOSE) down
