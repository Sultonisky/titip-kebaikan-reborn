<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans Core API (not Snap)
    |--------------------------------------------------------------------------
    |
    | This project uses Midtrans Core / Open API via midtrans/midtrans-php
    | (`Midtrans\CoreApi`, status, notification). Do not introduce Snap popup
    | / Snap.js checkout unless product explicitly switches.
    |
    | Keep real keys in .env / secrets only. Never commit production values.
    |
    */

    'server_key' => env('MIDTRANS_SERVER_KEY', ''),

    /*
    | Client key is still useful for Core API card tokenization (Midtrans.js),
    | not for Snap UI. Leave empty if the current flow is server-only VA/QRIS/etc.
    */
    'client_key' => env('MIDTRANS_CLIENT_KEY', ''),

    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    'is_sanitized' => (bool) env('MIDTRANS_IS_SANITIZED', true),

    /*
    | 3DS applies to credit-card Core API charges when enabled for the merchant.
    */
    'is_3ds' => (bool) env('MIDTRANS_IS_3DS', true),

];
