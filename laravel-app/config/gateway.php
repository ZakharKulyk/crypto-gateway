<?php

declare(strict_types=1);

return [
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
