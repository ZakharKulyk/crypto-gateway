# Gateway stabilization and deposit RCA

Clean-database diploma prototype, 30 November 2026. This is the gateway engineering spec for [the diploma investigation](../../research/SPEC.md). The findings come from source review. The acceptance checks below describe the runtime evidence to collect during implementation.

## Current payment path

1. Laravel creates a `pending` invoice with a quote from Go Rates, a receiving address and a 30-minute expiry. Go Rates supplies quotes.
2. The Laravel scheduler invokes invoice expiry and scan dispatch every 30 seconds. Dispatch queues a job per `pending` or `confirming` invoice. The worker uses Mempool for BTC, Etherscan for ETH or TronGrid for TRC-20 USDT. These are address scans. The gateway has no separate block indexing worker.
3. Each strategy matches candidates and calculates confirmations from explorer data. The scan job dispatches `BlockchainPaymentDetected`. A synchronous listener writes the payment, then the job advances the invoice, potentially through `confirming → confirmed → settled` in one scan. The dispatcher skips `confirmed` invoices. Here, `settled` is an internal invoice status.

[Invoice creation and expiry](../../../laravel-app/app/Modules/Invoices/Application/Services/Implementations/InvoiceServiceImplementation.php#L27) · [Schedule](../../../laravel-app/app/Modules/Invoices/InvoicesServiceProvider.php#L95) · [Scan job](../../../laravel-app/app/Modules/Invoices/Application/Jobs/CheckInvoicePaymentJob.php#L29) · [Payment listener](../../../laravel-app/app/Modules/Payments/Application/Listeners/RecordBlockchainPayment.php#L13)

## Fix order

### P0 — Attribute each payment to the intended invoice

Before stabilization, invoice creation picked the same first active wallet by currency. The strategies matched the receiving address and amount without an issuance boundary. The listener upserted by transaction hash and could change the row's invoice ID.

For the testnet, each merchant provisions pools of public receiving addresses for BTC, ETH and TRC-20 USDT on the configured networks. The gateway allocates one unused address from the merchant's matching pool in the invoice creation transaction. Read the wallet ID and address from the same allocation. Enforce address uniqueness per network across merchant pools and exclusive invoice allocation in the database. Keep issued addresses reserved after expiry or settlement and return a clear creation error if the merchant's pool is empty. Reject observations known to predate issuance. Start with fresh migrations and an empty database. Persist immutable payment ownership under a unique identity using the configured chain and the transfer identity at the granularity the strategy matches. BTC currently groups outputs paying the same address within a transaction. TRC-20 requires a stable event identity when multiple transfers share a hash. If an adapter cannot identify a transfer unambiguously, withhold automatic settlement for it.

Use the operator-run Artisan command that imports public receiving addresses from a text file with one address per line. Usage: `php artisan wallets:import-addresses <merchant-id> <currency> <file>`. The gateway resolves the network from its configuration for that currency. Validate the merchant, supported currency and address format for the configured network before importing. Reimporting the same addresses into the same pool is safe. Report conflicts with another pool without changing existing assignments.

Acceptance: the command populates the specified merchant and currency pool. Reimporting the same file creates no duplicates, and an invalid address or a conflicting pool assignment leaves existing records intact. Invoice creation uses only the owner's pool for the requested currency and configured network. Concurrent creation yields separate addresses or a clear capacity error. A historical transfer cannot settle a new invoice. Replaying one transfer cannot change its owner or settle two invoices. A transaction with distinct deposits for different invoice addresses does not overwrite either deposit.

[Wallet lookup](../../../laravel-app/app/Modules/Wallets/Application/Services/Implementations/WalletServiceImplementation.php#L13) · [Payment upsert](../../../laravel-app/app/Modules/Payments/Application/Listeners/RecordBlockchainPayment.php#L31) · [Current uniqueness constraint](../../../laravel-app/database/migrations/2026_06_05_084909_create_payments_table.php#L22)

### P0 — Commit the payment and invoice outcome together

The payment insert/update and invoice transitions are separate writes. The transition guard checks the status on the loaded model. Meanwhile, the expiry command updates pending rows directly. An overlapping scan can act on stale status, and a failure between the `confirmed` and `settled` writes can strand an invoice outside automatic dispatch.

Keep provider calls outside the transaction. Inside a short transaction, reload and lock the invoice, validate its current status and deadline, claim or update the payment, and apply the permitted transition sequence. Make expiry use the same transition boundary. Serialize scan jobs per invoice so older observations cannot overwrite newer ones, and keep the database uniqueness constraint as the final guard for payment ownership. Emit merchant notifications after commit.

Proposed deadline rule for the testnet: an eligible match must be accepted before `expires_at`; accepted payments can continue confirming afterward. The lock and deadline check determine the outcome of overlapping expiry and scan work. Record a scan failure or skipped scan separately, so expiry alone gives no assurance that a deposit was absent.

Acceptance: retry after a forced transaction failure produces one payment and one committed transition sequence. Concurrent jobs cannot regress a terminal invoice or duplicate the settlement notification. At the deadline, expiry and a queued scan cannot both win. A committed `confirming` invoice remains eligible after the deadline. Run the concurrency checks against MySQL.

[Scan job](../../../laravel-app/app/Modules/Invoices/Application/Jobs/CheckInvoicePaymentJob.php#L31) · [Model transition](../../../laravel-app/app/Modules/Invoices/Domain/Models/Invoice.php#L88) · [Bulk expiry](../../../laravel-app/app/Modules/Invoices/Application/Services/Implementations/InvoiceServiceImplementation.php#L86)

### P0 — Reject invalid settlement evidence

The ETH strategy checks address, amount and block height but ignores the transaction's execution outcome. All three strategies allow a fixed minimum amount tolerance around the expected amount. At sufficiently small quotes, the tolerance can admit a zero-value observation. USD conversion truncates to eight decimal places and invoice creation has no positive-crypto-amount check.

Truncate the quote to whole base units at issuance (8 decimals for BTC, 18 for ETH and 6 for USDT), use that amount in the URI and matching, and reject a zero result. Require a positive representable quote, a positive matching transfer, explicit successful execution where applicable, and the configured confirmation threshold. Use exact base-unit arithmetic for matching. For this first pass, match the exact quoted amount for a single transfer and record mismatches for review. Use the configured network and token contract consistently for the payment URI and scanner. Reject unsupported combinations at creation.

Present the quoted amount as the amount that must arrive at the deposit address. Compare it with the amount actually received. The gateway does not estimate the sender's fee for this check. For a BTC invoice of 100,000 satoshis, an eligible transfer delivering 100,000 satisfies the amount check regardless of the fee paid separately. A transfer delivering 99,500 leaves the invoice open and records expected amount, received amount and the 500-satoshi shortfall as `amount_mismatch`. The amount difference alone cannot establish that the sender deducted a fee. Any tolerance for underpayment requires an explicit merchant policy and is outside this increment. [Bitcoin Core fee deduction behavior](https://doxygen.bitcoincore.org/rpc_2spend_8cpp_source.html)

For ETH, read the per-transaction `txreceipt_status` field from the existing Etherscan `txlist` response. A value of `"1"` satisfies the execution check. A value of `"0"` rejects that payment candidate. An absent, empty, unrecognized or contradictory status leaves the execution outcome unknown and blocks settlement for that candidate. Record the observed field and a reason code for failed or unknown execution in the invoice timeline. The receipt status alone establishes the execution outcome. The underlying cause remains open without further evidence. [Etherscan txlist](https://docs.etherscan.io/api-reference/endpoint/txlist) · [Ethereum receipt status](https://eips.ethereum.org/EIPS/eip-658)

Acceptance: valid BTC, ETH and TRC-20 fixtures reach their expected states through the job. ETH candidates with failed or unknown execution remain ineligible for settlement even above the confirmation threshold, and the timeline distinguishes the two outcomes. Zero-value and amount-mismatch fixtures cannot settle. A quote truncated to zero fails before a payment URI is issued. An eligible fixture below the confirmation threshold stays `confirming`.

[ETH matching](../../../laravel-app/app/Modules/Invoices/Application/Services/Blockchain/EthereumBlockchainStrategy.php#L47) · [BTC tolerance](../../../laravel-app/app/Modules/Invoices/Application/Services/Blockchain/BitcoinBlockchainStrategy.php#L40) · [USDT tolerance](../../../laravel-app/app/Modules/Invoices/Application/Services/Blockchain/UsdtTrc20BlockchainStrategy.php#L48) · [Quote conversion](../../../laravel-app/app/Modules/Rates/Domain/ValueObjects/CurrencyRate.php#L30)

### P1 — Run the scheduler and distinguish scan failures from empty results

The project Compose configuration starts a queue worker and one scheduler service. Independently, strategy exceptions and several malformed provider responses become empty results. The worker can therefore treat a failed scan as a successful scan with no matching payment.

Verify the existing Compose scheduler through `make up`. Treat provider errors and unusable responses as failed attempts, preserving the worker's retry behavior. Distinguish dispatch, scan start, provider failure, successful empty scan, and matching candidate. Verify this alongside the safer settlement path before enabling unattended scanning.

Acceptance: a Compose smoke test shows a scheduled dispatch reaching the worker without manual Artisan invocation. Faked provider errors are recorded as failures and retried, while a valid empty response produces a completed scan with no match. A dispatched job with no recorded start remains distinguishable from a failed scan.

[Compose worker](../../../docker-compose.yml#L16) · [Schedule registration](../../../laravel-app/app/Modules/Invoices/InvoicesServiceProvider.php#L95) · [ETH exception handling](../../../laravel-app/app/Modules/Invoices/Application/Services/Blockchain/EthereumBlockchainStrategy.php#L117) · [BTC malformed response](../../../laravel-app/app/Modules/Invoices/Infrastructure/Clients/MempoolBitcoinClient.php#L42)

## Diploma component — invoice lifecycle evidence

**Proposed approach.** Keep the existing Laravel `InvoiceStatus` enum and its transition rules. Add a small append-only invoice timeline in MySQL and a read-only Artisan command that exports ordered JSON by invoice ID. Transition rows are committed with the corresponding writes. Dispatch and scan attempts are recorded at their own boundaries so failures remain visible. A transition-only history would miss failures where status stays the same. A separate workflow engine would duplicate state ownership and add another component to the experiment.

Each entry has a stable ID, timestamp, invoice ID, type and source. Scan entries carry an attempt ID, provider, network and a bounded reason code. Candidate decisions include transfer identity, expected and observed base units, and observed and required confirmations when available. Record provider-reported block height, tip height or block hash when available, with their source and observation time. Transition entries carry old and new state and link to the evidence used by the decision. Export allow-listed fields using synthetic or testnet fixtures. Missing fields and old invoices without a timeline remain explicit evidence gaps.

Measure the time from the first recorded observation of an eligible transfer meeting the confirmation threshold to the gateway acknowledging the successful database commit for that transfer and invoice. Record the observation independently before the payment transaction so it survives a rollback. Correlate failed write attempts and retries with the same invoice and transfer. Report the duration only when both timestamps exist. For example, an observation at 10:00 followed by a failed write and a successful retry at 10:02 gives a two-minute gateway processing delay. The interval between `confirmed` and `settled` inside one commit has no independent meaning for this metric.

| Question | Minimum evidence |
| --- | --- |
| Is the payment waiting for confirmations? | A recent successful scan matched an eligible transfer and recorded both the count and the threshold. |
| Did scan work stop before or after dispatch? | Timestamped dispatch, start and completion records. A gap localizes the last observed stage. Silence alone leaves the cause open. |
| Is the explorer reporting a stalled chain? | Successful observations with fresh timestamps and unchanged reported tip. An independent reference observation would be needed to distinguish a stale explorer from a stalled chain. |
| Did reconciliation reject the payment? | A candidate decision records the expected and observed amount, execution status or ownership conflict, plus its source. |
| Is there evidence of a reorg? | Compatible observations about block identity and canonicality. A lower confirmation count or missing transfer alone leaves the cause open. |

**First replay.** Use the existing strategy or HTTP fakes to produce three synthetic invoices that all remain `confirming`: a fresh successful scan with 2 of 3 confirmations, a later timed-out scan after the same initial observation, and a trace with no later evidence. Use a fixed clock and the same event fields for each case. Record the injected cause separately from the export. Compare the diagnosis possible from current status alone with the diagnosis possible from the exported evidence. The first case supports waiting for confirmations as of the latest scan. The second supports a failed latest scan and an unknown current confirmation count. The third yields `INCONCLUSIVE`. Require each conclusion to cite the relevant event IDs. This supplies one reproducible PRO1 case and an evidence format for later diagnostic experiments.

Scope for this increment is testnet invoice processing and evidence export. Post-settlement reorg recovery, partial payments, custody or key management, and the thesis agent and its RPC tools are deferred. Keep the initial regression suite focused on the acceptance checks above.

[Invoice status rules](../../../laravel-app/app/Modules/Invoices/Domain/Enums/InvoiceStatus.php#L28) · [Research synthesis on transitions, evidence and reproducibility](../../research/blockchain_rca_research_context.md#5-синтез-как-источники-дополняют-друг-друга)

## Verification baseline

`docker compose config --services` lists `php`, `queue-worker`, `scheduler`, `go-rates`, `mysql` and `redis`. This verifies the checked-in service list. Runtime reproduction remains pending. PHP and Composer were unavailable on PATH, the Laravel vendor autoloader was absent and the Docker daemon was unreachable in the review environment.
