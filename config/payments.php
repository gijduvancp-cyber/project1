<?php

return [
    'payme' => [
        'merchant_id' => env('PAYME_MERCHANT_ID'),
        'login' => env('PAYME_LOGIN', 'Paycom'),
        'key' => env('PAYME_KEY'),
        'checkout_url' => env('PAYME_CHECKOUT_URL', 'https://test.paycom.uz'),
    ],
    'click' => [
        'merchant_id' => env('CLICK_MERCHANT_ID'),
        'service_id' => env('CLICK_SERVICE_ID'),
        'secret_key' => env('CLICK_SECRET_KEY'),
        'callback_ips' => env('CLICK_CALLBACK_IPS'),
        'checkout_url' => env('CLICK_CHECKOUT_URL', 'https://my.click.uz/services/pay'),
    ],
];
