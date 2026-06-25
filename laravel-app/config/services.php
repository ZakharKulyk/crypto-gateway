<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'go_rates' => [
        'base_url' => env('GO_RATES_URL', 'http://go-rates:8080/api/v1'),
        'timeout' => env('GO_RATES_TIMEOUT', 3),
    ],

    'etherscan' => [
        'api_url' => env('ETHERSCAN_API_URL', 'https://api.etherscan.io/v2/api'),
        'api_key' => env('ETHERSCAN_API_KEY', ''),
        'chain' => env('ETHERSCAN_CHAIN', 'sepolia'),
    ],

    'blockstream' => [
        'network' => env('BITCOIN_NETWORK', 'testnet4'),
    ],
    'confirmations' => [
        'BTC_small' => env('CONFIRMATIONS_BTC_SMALL', 1),
        'BTC_large' => env('CONFIRMATIONS_BTC_LARGE', 3),
        'BTC_threshold_usd' => env('CONFIRMATIONS_BTC_THRESHOLD_USD', 100.0),
        'ETH' => env('CONFIRMATIONS_ETH', 12),
        'USDT' => env('CONFIRMATIONS_USDT', 19),
    ],

    'tron' => [
        'network' => env('TRON_NETWORK', 'nile'),
        'api_key' => env('TRON_API_KEY'),
        'usdt_contract' => env(
            'TRON_USDT_CONTRACT_ADDRESS',
            // Default = Nile testnet USDT TRC-20 contract.
            // Mainnet:  TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t
            // Shasta:   TDZDd58a44n5Bvg7pfpcdWhZpv7XSt9PsU
            // Nile:     TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf
            'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf'
        ),

    ]
];
