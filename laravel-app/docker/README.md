# Docker notes

The root `docker-compose.yml` runs Laravel, the queue worker, the scheduler, Go rates, MySQL, and Redis. Run `make up` from the repository root to build the images, prepare Laravel, and apply migrations. Run `make test` to test both applications.

Laravel reads `laravel-app/.env`. Use `laravel-app/.env.example` for the network, explorer, and confirmation settings. Compose supplies the database and Redis connection settings to the Laravel containers, and Laravel uses `http://go-rates:8080/api/v1` for exchange rates.

## GitHub Actions

[The CI workflow](../../.github/workflows/ci.yml) runs on every push and on pull request opens and updates. A push to a branch with an open PR can trigger both runs. Each run starts three independent jobs on GitHub-hosted Ubuntu runners.

- **Laravel (SQLite)** runs `make test-php`. The MySQL concurrency test is expected to skip here.
- **Go** runs `make test-go`.
- **Full stack (Docker Compose)** starts a fresh MySQL and Redis, runs the concurrency test on MySQL, and checks migrations, Laravel HTTP, rates through Go and Redis, queue processing, and scheduled invoice expiry.

Open **Actions → CI → Full stack (Docker Compose)** to see each probe's result. The script prints container logs before tearing down the stack on failure. You can also run the same check in a fresh checkout with Bash and Docker Compose.

```bash
bash scripts/ci/smoke-compose.sh
```

The script creates a test `laravel-app/.env` and installs dependencies in that checkout. Its Compose project uses its own containers, volumes and network without publishing host ports.

The default networks are Bitcoin Testnet4, Ethereum Sepolia, and Tron Nile. `ETHERSCAN_CHAIN` controls the Ethereum deposit network, scanner, and payment URI. When choosing a different network, import receiving addresses for that network. Set `TRON_USDT_CONTRACT_ADDRESS` when switching away from Nile. ERC-20 payment URI generation on an Ethereum chain other than Sepolia requires `ETH_USDT_CONTRACT_ADDRESS`.

