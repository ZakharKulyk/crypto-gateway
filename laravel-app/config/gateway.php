<?php

declare(strict_types=1);

return [
    'networks' => [
        'bitcoin' => [
            'chain' => env('BITCOIN_NETWORK', 'testnet4'),
            'confirmations' => [
                'small' => (int) env('CONFIRMATIONS_BTC_SMALL', 1),
                'large' => (int) env('CONFIRMATIONS_BTC_LARGE', 3),
                'threshold_usd' => (float) env('CONFIRMATIONS_BTC_THRESHOLD_USD', 100),
            ],
        ],
        'ethereum' => [
            'chain' => env('ETHERSCAN_CHAIN', 'sepolia'),
            'explorer_url' => env('ETHERSCAN_API_URL', 'https://api.etherscan.io/v2/api'),
            'explorer_api_key' => env('ETHERSCAN_API_KEY', ''),
            'usdt_contract' => env('ETH_USDT_CONTRACT_ADDRESS'),
            'default_usdt_contracts' => [
                'sepolia' => '0xaA8E23Fb1079EA71e0a56F48a2aA51851D8433D0',
            ],
            'confirmations' => (int) env('CONFIRMATIONS_ETH', 12),
        ],
        'tron' => [
            'chain' => env('TRON_NETWORK', 'nile'),
            'explorer_api_key' => env('TRON_API_KEY'),
            // Default contract for Nile.
            'usdt_contract' => env('TRON_USDT_CONTRACT_ADDRESS', 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf'),
            'confirmations' => (int) env('CONFIRMATIONS_USDT', 19),
        ],
    ],

    // Sample receiving addresses used by WalletDatabaseSeeder.
    'wallets' => [
        'ETH' => [
            'address' => env('GATEWAY_ETH_ADDRESS', '0x60c858d4F2A2C8720434cBe429C8ff43B6E56F4F'),
        ],
        'BTC' => [
            'address' => env('GATEWAY_BTC_ADDRESS', 'tb1qsqjm7mn4pg2lmkyrrlx8h3wkpk5hcv4jpmxnep'),
        ],
        'USDT' => [
            'address' => env('GATEWAY_TRON_ADDRESS', 'TWY8SWt8WGF841SbrvcwNpq7mPdAH4dZwF'),
        ],
    ],
];
