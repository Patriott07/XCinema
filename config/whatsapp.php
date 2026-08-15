<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Provider WhatsApp
    |--------------------------------------------------------------------------
    |
    | Default: fonnte (https://fonnte.com) — gateway WhatsApp Indonesia.
    | Cukup satu token API. Kuota gratis tersedia untuk pengujian.
    |
    */

    'provider' => env('WHATSAPP_PROVIDER', 'fonnte'),

    'from_name' => env('WHATSAPP_FROM_NAME', env('APP_NAME', 'E-Cinema')),

    'fonnte' => [
        'token' => env('WHATSAPP_FONNTE_TOKEN'),
        'base_url' => env('WHATSAPP_FONNTE_BASE_URL', 'https://api.fonnte.com'),
        'timeout' => env('WHATSAPP_FONNTE_TIMEOUT', 15),
    ],

];