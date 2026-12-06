<?php

return [
    'seed_users' => [
        'admin' => [
            'name' => 'Hotel Admin',
            'email' => env('HOTEL_ADMIN_EMAIL', 'admin@hotel.com'),
            'password' => env('HOTEL_ADMIN_PASSWORD', 'Password123!'),
            'role_name' => 'Admin',
        ],
        'cashier' => [
            'name' => 'Hotel Cashier',
            'email' => env('HOTEL_CASHIER_EMAIL', 'cashier@hotel.com'),
            'password' => env('HOTEL_CASHIER_PASSWORD', 'Password123!'),
            'role_name' => 'Cashier',
        ],
        'customer' => [
            'name' => 'Hotel Customer',
            'email' => env('HOTEL_CUSTOMER_EMAIL', 'customer@hotel.com'),
            'password' => env('HOTEL_CUSTOMER_PASSWORD', 'Password123!'),
            'role_name' => 'Customer',
        ],
    ],
];