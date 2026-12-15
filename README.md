# Crypto Gateway

Crypto Gateway is a self-hosted cryptocurrency payment processor built with Laravel and Go. It gives applications a single API to issue invoices in US dollars, accept BTC, ETH, or USDT, and track each payment from the first detected transfer to settlement.

The merchant keeps control of the funds. Payments go directly to addresses the merchant supplies, and the gateway needs only public addresses to monitor them. It handles exchange rates, address allocation, and blockchain confirmations across Bitcoin, Ethereum, and TRON.

## From invoice to settlement

An application submits an order ID, a dollar amount, and the currency the payer selected. The gateway locks in the exchange rate, reserves a receiving address, and returns the amount due and a payment URI. The quoted amount stays fixed even as market prices change.

A single blockchain transaction can contain several payments. On Bitcoin, the gateway adds up the outputs sent to the invoice address. On TRON, it checks the USDT contract and identifies each token transfer by its position in the transaction. This lets the gateway distinguish payments that share a transaction hash and track their confirmations independently.

Once a matching transfer appears, the invoice moves to `confirming`. The gateway marks it as `settled` when the transfer reaches the required confirmation count. An invoice that remains `pending` for 30 minutes expires. Merchants can filter invoice history by status, currency, or date and export it as CSV.

## Architecture

The [Laravel application](laravel-app/app/Modules) manages merchants, wallets, invoices, and payments. It reserves a receiving address and creates the invoice in one MySQL transaction, so concurrent requests cannot claim the same address. A scheduler dispatches blockchain scans to queue workers. Repeated scans update the existing payment record without crediting the transfer twice.

The [Go service](go-rates) fetches exchange rates from Binance and CoinGecko in parallel every 30 seconds. It caches the results in Redis, keeping external price requests out of the invoice creation path. Each invoice stores the exchange rate and its source.

## Getting started

The default configuration uses Bitcoin Testnet4, Ethereum Sepolia, and TRON Nile for USDT (TRC-20). Use test funds and receiving addresses for the selected network.

With Docker Compose v2 and GNU Make installed, start Docker and run this command from the repository root.

```sh
make up
```

This builds the services, prepares `laravel-app/.env`, installs dependencies, and runs migrations. Check [API health](http://localhost:8000/up) and [exchange rates](http://localhost:8080/api/v1/rates) to verify the stack is running.

Follow the [first invoice guide](docs/first-invoice.md) to register a merchant, import a public receiving address, and issue a Bitcoin invoice. The [environment template](laravel-app/.env.example) lists the available networks, explorer credentials, and confirmation thresholds.

Run `make down` to stop the services and keep local data.

## Testing

Run `make test` for both application suites, or use `make test-php` and `make test-go` separately.

The default Laravel suite uses in-memory SQLite. [CI](.github/workflows/ci.yml) also tests concurrent address allocation on MySQL and verifies that the API, rates service, queue worker, and scheduler work together. The [Docker guide](laravel-app/docker/README.md) explains how to run those checks locally.
