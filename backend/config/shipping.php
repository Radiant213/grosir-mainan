<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Shipping Rate Driver
    |--------------------------------------------------------------------------
    | Supported drivers: "mock", "biteship", "rajaongkir"
    */
    'driver' => env('SHIPPING_DRIVER', 'mock'),

    'biteship' => [
        'api_key' => env('BITESHIP_API_KEY', ''),
        'base_url' => rtrim((string) env('BITESHIP_BASE_URL', 'https://api.biteship.com'), '/'),
        'timeout' => (int) env('BITESHIP_TIMEOUT', 10),
        'couriers' => env('BITESHIP_COURIERS', 'jne,jnt,sicepat,pos,indah_cargo,sentral_cargo'),
    ],

    'rajaongkir' => [
        'api_key' => env('RAJAONGKIR_API_KEY', ''),
        'base_url' => rtrim((string) env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'), '/'),
        'timeout' => (int) env('RAJAONGKIR_TIMEOUT', 10),
        'couriers' => env('RAJAONGKIR_COURIERS', 'jne:jnt:sicepat:pos'),
    ],
];
