<?php

return [
    'codes' => [
        1 => env('GATE_ACCESS_CODE_1'),
        2 => env('GATE_ACCESS_CODE_2'),
        3 => env('GATE_ACCESS_CODE_3'),
    ],

    'cookie_name' => env('GATE_KIOSK_COOKIE_NAME', 'gate_kiosk_code'),
    'cookie_ttl_minutes' => (int) env('GATE_KIOSK_COOKIE_TTL', 60 * 24 * 30),
];