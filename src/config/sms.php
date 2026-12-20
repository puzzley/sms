<?php

return [
    'default' => env('DEFAULT_SMS_SERVICE', 'KaveNegar'),

    'table' => [
        'verifications' => 'puzzley_sms_verifications',
    ],

    'PayamResan' => [
        'username' => env('PAYAMRESAN_USERNAME', ''),
        'password' => env('PAYAMRESAN_PASSWORD', ''),
        'service_numbers' => [
            'default' => env('PAYAMRESAN_SERVICE_NUMBER_DEFAULT', ''),
        ],
    ],

    'KaveNegar' => [
        'api_key' => env('KAVENEGAR_API_KEY', ''),
        'format'  => env('KAVENEGAR_FORMAT', 'json'),
        'service_numbers' => [
            'default' => env('KAVENEGAR_SERVICE_NUMBER_DEFAULT', ''),
        ],
    ],

    'Farazsms' => [
        'api_key'       => env('FARAZSMS_API_KEY', ''),
        'base_url'      => env('FARAZSMS_BASE_URL', 'https://api.iranpayamak.com'),
        'line_number'   => env('FARAZSMS_LINE_NUMBER', env('FARAZSMS_SERVICE_NUMBER_DEFAULT', '')),
        'number_format' => env('FARAZSMS_NUMBER_FORMAT', 'english'),
        'service_numbers' => [
            'default' => env('FARAZSMS_SERVICE_NUMBER_DEFAULT', env('FARAZSMS_LINE_NUMBER', '')),
            'pattern' => env('FARAZSMS_SERVICE_NUMBER_PATTERN', env('FARAZSMS_LINE_NUMBER', env('FARAZSMS_SERVICE_NUMBER_DEFAULT', ''))),
        ],
    ],
];
