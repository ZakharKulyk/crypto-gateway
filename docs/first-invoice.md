# Create a test invoice

[Start the gateway locally](../README.md#getting-started) and run the commands below from the repository root in the same Bash session. You will need curl and a Bitcoin Testnet4 receiving address.

The default networks are Bitcoin Testnet4, Ethereum Sepolia, and Tron Nile (USDT TRC-20). Use testnet addresses and funds. See [the environment template](../laravel-app/.env.example) for explorer API keys, network settings, and confirmation thresholds.

## Register, activate, and sign in

```bash
API=http://localhost:8000/api/v1
curl -sS -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"name":"Demo Shop","email":"demo@example.com","password":"local-demo-only","password_confirmation":"local-demo-only"}' \
  "$API/merchants/register"

docker compose exec php php artisan merchants:activate demo@example.com

curl -sS -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"demo@example.com","password":"local-demo-only"}' \
  "$API/merchants/login"
```

## Import an address and create an invoice

Copy the login response's `id` and `token` into the variables below. Save one or more **public Bitcoin Testnet4 receiving addresses** you control in `laravel-app/storage/btc.txt`, one per line. Never include private keys or seed phrases.

```bash
MERCHANT_ID='replace-with-id'
TOKEN='replace-with-token'
docker compose exec php php artisan wallets:import-addresses "$MERCHANT_ID" BTC storage/btc.txt

curl -sS -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"amount_usd":25,"currency":"BTC","order_id":"demo-001"}' \
  "$API/invoices"
```

A successful request returns HTTP 201 with the crypto amount, receiving address, and `payment_uri`. To check the invoice status, use the unversioned history endpoint.

```bash
curl -sS -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
  http://localhost:8000/api/invoices/history
```
