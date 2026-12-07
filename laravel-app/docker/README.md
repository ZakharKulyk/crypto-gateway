# Docker notes

The root `docker-compose.yml` runs Laravel, the queue worker, the scheduler, Go rates, MySQL, and Redis. Run `make up` from the repository root to build the images, prepare Laravel, and apply migrations. Run `make test` to test both applications.

Laravel reads `laravel-app/.env`. Use `laravel-app/.env.example` for the network, explorer, and confirmation settings. Compose supplies the database and Redis connection settings to the Laravel containers, and Laravel uses `http://go-rates:8080/api/v1` for exchange rates.

The default networks are Bitcoin Testnet4, Ethereum Sepolia, and Tron Nile. `ETHERSCAN_CHAIN` controls the Ethereum deposit network, scanner, and payment URI. When choosing a different network, import receiving addresses for that network. Set `TRON_USDT_CONTRACT_ADDRESS` when switching away from Nile. ERC-20 payment URI generation on an Ethereum chain other than Sepolia requires `ETH_USDT_CONTRACT_ADDRESS`.

