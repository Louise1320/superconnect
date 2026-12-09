<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Clinic Operating Hours (Environment Attribute for ABAC)
    |--------------------------------------------------------------------------
    */
    'clinic_hours' => [
        'enforce' => env('SUPERCONNECT_ENFORCE_HOURS', false),
        'start_hour' => (int) env('SUPERCONNECT_START_HOUR', 6),
        'end_hour' => (int) env('SUPERCONNECT_END_HOUR', 22),
    ],

    /*
    |--------------------------------------------------------------------------
    | AJAX Polling Interval (Milliseconds: 5,000 - 10,000 ms)
    |--------------------------------------------------------------------------
    */
    'polling_interval_ms' => (int) env('SUPERCONNECT_POLLING_MS', 7000),

    /*
    |--------------------------------------------------------------------------
    | Allowed Terminal Subnets / IPs (Empty = Allow Any Local/LAN IP)
    |--------------------------------------------------------------------------
    */
    'allowed_terminal_ips' => array_filter(
        array_map('trim', explode(',', (string) env('SUPERCONNECT_ALLOWED_IPS', '')))
    ),

    /*
    |--------------------------------------------------------------------------
    | PhilHealth / YAKAP Yearly Benefit Limit (PHP)
    |--------------------------------------------------------------------------
    */
    'philhealth' => [
        'yearly_limit' => (float) env('PHILHEALTH_YEARLY_LIMIT', 20000.00),
    ],
];
