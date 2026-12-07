#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/../.."

if [[ -e laravel-app/.env || -L laravel-app/.env || -e laravel-app/bootstrap/cache/config.php ]]; then
    echo "Use a fresh checkout without a Laravel .env or cached configuration." >&2
    exit 1
fi

project="gateway-ci-$(date +%s)-$$"
compose=(docker compose --project-name "$project" -f docker-compose.yml -f compose.ci.yml)
probe=(timeout --kill-after=2s 10s "${compose[@]}" exec -T)
"${compose[@]}" config --quiet

finish() {
    local status=$?
    trap - EXIT

    if (( status != 0 )); then
        "${compose[@]}" ps --all || true
        "${compose[@]}" logs --no-color --tail=120 || true
    fi

    "${compose[@]}" down --volumes --remove-orphans --rmi local || {
        if (( status == 0 )); then
            status=1
        fi
    }
    exit "$status"
}
trap finish EXIT

wait_for() {
    local description=$1
    local deadline=$((SECONDS + $2))
    shift 2

    until "$@"; do
        if (( SECONDS >= deadline )); then
            echo "Timed out: $description" >&2
            return 1
        fi
        sleep 2
    done
    echo "Passed: $description"
}

check_rates() {
    local timestamp
    timestamp=$(date -u +%Y-%m-%dT%H:%M:%SZ) || return
    "${probe[@]}" redis redis-cli -e -x SET go-rates:latest >/dev/null <<-EOF || return
	{"BTC":{"usd":65000,"source":"ci-fixture","updated_at":"$timestamp"},"ETH":{"usd":3200,"source":"ci-fixture","updated_at":"$timestamp"},"USDT":{"usd":1,"source":"ci-fixture","updated_at":"$timestamp"},"_meta":{"fetched_at":"$timestamp","stale":false}}
	EOF
    "${probe[@]}" -e CACHE_STORE=array php php tests/Smoke/compose.php rates
}

check_http() {
    local status
    status=$("${probe[@]}" php sh -ec 'curl -fsS --max-time 5 -o /dev/null -w "%{http_code}" http://127.0.0.1/up') || return
    [[ "$status" == 200 ]]
}

echo "Building stack for $project"
"${compose[@]}" build php queue-worker scheduler go-rates
"${compose[@]}" up -d --wait --wait-timeout 120 mysql redis

echo "Running address allocation concurrency test on MySQL"
"${compose[@]}" run --rm --no-deps -T php sh -ec '
    cp .env.example .env
    composer install --no-interaction --prefer-dist
    php artisan key:generate --no-interaction
    php vendor/bin/phpunit --fail-on-skipped --fail-on-incomplete --fail-on-risky --fail-on-empty-test-suite \
        tests/Feature/Wallets/ConcurrentAllocationTest.php
    php artisan migrate --force
'

invoice_id=$("${compose[@]}" run --rm --no-deps -T php php tests/Smoke/compose.php prepare)
if ! [[ "$invoice_id" =~ ^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$ ]]; then
    echo "Smoke setup did not return a valid invoice ID." >&2
    exit 1
fi
"${compose[@]}" up -d --no-build --wait --wait-timeout 120

wait_for "Laravel HTTP health" 30 check_http
wait_for "Laravel reads fixture rates through Go and Redis" 30 check_rates
wait_for "worker processes a database-queued job" 30 "${probe[@]}" php php tests/Smoke/compose.php worker
wait_for "scheduler expires the overdue invoice" 90 "${probe[@]}" php php tests/Smoke/compose.php scheduler "$invoice_id"
