<?php

return [

    'enabled' => (bool) env('DEMO_MODE', false),

    'accounts' => [
        'seller' => [
            'email' => 'demo@presto.it',
            'name' => 'Marco Bianchi',
            'password' => env('DEMO_PASSWORD_SELLER'),
        ],
        'revisor1' => [
            'email' => 'revisor1@presto.it',
            'name' => 'Sara Conti',
            'password' => env('DEMO_PASSWORD_REVISOR1'),
            'is_revisor' => true,
        ],
        'revisor2' => [
            'email' => 'revisor2@presto.it',
            'name' => 'Luca Ferri',
            'password' => env('DEMO_PASSWORD_REVISOR2'),
            'is_revisor' => true,
        ],
        'admin' => [
            'email' => 'admin@presto.it',
            'name' => 'Elena Greco',
            'password' => env('DEMO_PASSWORD_ADMIN'),
            'is_admin' => true,
        ],
    ],

];
