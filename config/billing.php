<?php

return [
    'payments' => [
        'proof_disk' => env('LMS_PAYMENT_PROOF_DISK', 'local'),
        'max_proof_kb' => (int) env('LMS_PAYMENT_PROOF_MAX_KB', 5120),
        'platform_bank_accounts' => json_decode(env('LMS_PLATFORM_BANK_ACCOUNTS', '[]'), true) ?: [],
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'signature_key' => env('MIDTRANS_SIGNATURE_KEY'),
        'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        'api_url' => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com',
    ],
];
