<?php

return [
    'activation_workflow' => [
        'email' => [
            'standard_prefix' => env('STARLINK_STANDARD_LOGIN_PREFIX', 'ahmadsyria'),
            'mini_prefix' => env('STARLINK_MINI_LOGIN_PREFIX', 'ahmadsham'),
            'domain' => env('STARLINK_COMPANY_LOGIN_DOMAIN', 'shamstar.site'),
        ],
    ],
];
