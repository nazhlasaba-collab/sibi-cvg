<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'guard'     => 'web',
        'passwords' => 'users',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    */

    'guards' => [
        'api' => [
            'driver'   => 'token',
            'provider' => 'users',
            'hash'     => false,
        ],
        'web' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],
        'system_user' => [
            'driver'   => 'session',
            'provider' => 'system_user',
        ],
        'user' => [
            'driver'   => 'session',
            'provider' => 'user',
        ],

        // 🆕 Guard para Sanctum (resuelve SystemUser)
        'sanctum' => [
            'driver'   => 'sanctum',
            'provider' => 'system_users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model'  => App\Models\User::class,
        ],
        'user' => [
            'driver' => 'eloquent',
            'model'  => App\Models\User::class,
        ],
        'system_user' => [
            'driver' => 'eloquent',
            'model'  => App\Models\SystemUser::class,
        ],

        // 🆕 Provider en plural para Sanctum
        'system_users' => [
            'driver' => 'eloquent',
            'model'  => App\Models\SystemUser::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table'    => 'password_resets',
            'expire'   => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    */

    'password_timeout' => 10800,

];